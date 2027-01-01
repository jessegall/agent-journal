<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

use App\Drivers\Exceptions\LockedFileMismatch;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Docker\ImageSealReader;
use App\Engine\Domains\OpenConnections;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Exceptions\DriverImagePreparing;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverImageResolver;
use Carbon\CarbonImmutable;
use Domain\Toolkits\Catalogue\InstalledCatalogueReader;
use Domain\Toolkits\Commands\ClaimToolkitBuild\ClaimToolkitBuildCommand;
use Domain\Toolkits\Commands\FinishToolkitAttempt\FinishToolkitAttemptCommand;
use Domain\Toolkits\Commands\RecordBuildStep\RecordBuildStepCommand;
use Domain\Toolkits\Commands\RecordProgramProbe\RecordProgramProbeCommand;
use Domain\Toolkits\Commands\ReturnToolkitBuild\ReturnToolkitBuildCommand;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Data\RecordAttemptStepData;
use Domain\Toolkits\Dto\AttemptEnd;
use Domain\Toolkits\Dto\BuildWork;
use Domain\Toolkits\Dto\BuildWorker;
use Domain\Toolkits\Dto\SealedImage;
use Domain\Toolkits\Exceptions\ArchiveRefused;
use Domain\Toolkits\Exceptions\ImageContextRefused;
use Domain\Toolkits\Exceptions\ReleaseFileRefused;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Jobs\ProposeStoredLines;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Support\UnapprovedLinesReader;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Str;
use Throwable;

/**
 * Builds the agent image of a queued build: claims it with a fresh secret, and for the worker that won installs each
 * step, assembles the image and reports every step and the end, all outside any transaction.
 */
final readonly class ToolkitImageInstaller
{
    private const int BUILD_SECONDS = 1800;

    /**
     * The errors that end an install for good, as they come again at the next try.
     */
    private const array INSTALL_FAILURES = [
        ArchiveRefused::class,
        ImageBuildFailed::class,
        ImageContextRefused::class,
        LockedFileMismatch::class,
        ReleaseFileRefused::class,
    ];

    public function __construct(
        private CommandBus $commands,
        private DriverImageResolver $images,
        private InstallStepRenderer $renderer,
        private AccountProviderRegistry $providers,
        private InstalledCatalogueReader $catalogue,
        private ToolkitProbeRunner $probes,
        private OpenConnections $connections,
        private ImageSealReader $seals,
        private UnapprovedLinesReader $unapproved,
        private Dispatcher $jobs,
        private ToolkitImageSealer $sealer,
    ) {}

    /**
     * Claims the build at the version the job was handed, and gives the work of the attempt only when this worker won.
     *
     * @param  RunToolkitBuild  $job
     * @return Option<BuildWork>
     */
    public function claim(RunToolkitBuild $job): Option
    {
        $deadline = CarbonImmutable::now()->addSeconds(self::BUILD_SECONDS);
        $connection = new Some($this->connections->currentName());
        $worker = new BuildWorker(Str::random(48), $this->catalogue->digest(), $connection);

        $this->commands->dispatch(new ClaimToolkitBuildCommand($job->buildId, $job->version, $worker));

        $build = ToolkitBuild::query()->findOrFail($job->buildId);

        return $build->workOwnedBy($worker, $deadline);
    }

    /**
     * Installs the work's steps, assembles the image, checks its programs and reports the end. An install that failed for
     * good ends the attempt as failed, and anything else that stops it as interrupted. While another worker builds an
     * image it needs, or once its own worker has to stop, the build goes back in the queue.
     *
     * @param  RunToolkitBuild  $job
     * @param  BuildWork  $work
     *
     * @throws Throwable
     */
    public function execute(RunToolkitBuild $job, BuildWork $work): void
    {
        $printed = new CollectedOutput();

        try {
            $sealed = $this->checkedImage($job, $work, $printed);
        } catch (DriverImagePreparing) {
            $this->giveBack($work);

            return;
        } catch (Throwable $stopped) {
            // What was under way when the worker had to stop ends with an error of its own, such as a lost connection.
            if ($job->isInterrupted()) {
                $this->giveBack($work);

                return;
            }

            $this->finish($work, self::stoppedBy($stopped, $printed));

            throw $stopped;
        }

        $this->finish($work, AttemptEnd::built($sealed->image->digest, $sealed->seal));
    }

    /**
     * The assembled image once each of its programs was run in it, with a report of each check.
     */
    private function checkedImage(RunToolkitBuild $job, BuildWork $work, CollectedOutput $printed): SealedImage
    {
        $sealed = $this->assembledImage($job, $work, $printed);
        $image = $sealed->image;
        $driverProgram = $this->providers->of($work->provider)->executableName();

        foreach ($this->probes->verify($image, $work, $driverProgram) as $probe) {
            $this->commands->dispatch(
                new RecordProgramProbeCommand($work->buildId, $work->number, $work->worker(), $probe),
            );

            $job->assertGoesOn();
        }

        return $sealed;
    }

    /**
     * The driver's image with every step installed into it and its Dockerfile lines run, each step reported as it is
     * done and the steps of lines once the assembly that runs them is.
     */
    private function assembledImage(RunToolkitBuild $job, BuildWork $work, CollectedOutput $printed): SealedImage
    {
        $this->assertLinesApproved($work);

        $receive = self::receive($job, $printed, ...);
        $provider = $this->images->providerImage($this->providers->of($work->provider), new Some($receive));
        $sources = [];

        foreach ($work->steps as $step) {
            $job->assertGoesOn();

            $plan = $this->renderer->plan($step, $work->platform);

            $sources[] = $this->images->obtain(
                $plan,
                $work->deadline,
                fn () => $this->renderer->prepare($step, $work->platform, $plan),
                $receive,
            );

            $this->finishStep($work, $step->reference->key);
        }

        $protected = $this->providers->of($work->provider)->files()->sealPaths();
        $seal = $this->seals->sealOf($provider->digest, $protected);

        if ($sources === [] && $work->lineSteps === []) {
            return new SealedImage($provider, $seal);
        }

        $name = $this->sealer->nameOf(self::selectionOf($work), $work->provider);
        $assembly = $this->renderer->assembly($name, $provider, $sources, $work);
        $built = $this->images->obtain($assembly, $work->deadline, self::nothingToPrepare(...), $receive);
        $sealed = $this->sealer->layered($name, $provider, $built, $seal, $work->deadline, $receive);

        foreach ($work->lineSteps as $step) {
            $this->finishStep($work, $step->reference->key);
        }

        return $sealed;
    }

    /**
     * Stops the build of lines no user approved, and puts them before the users. It counts as interrupted, so the next
     * start builds it again once they are approved.
     *
     * @param  BuildWork  $work
     *
     * @throws ToolkitRefused
     */
    private function assertLinesApproved(BuildWork $work): void
    {
        $unapproved = $this->unapprovedOf($work);

        if ($unapproved === []) {
            return;
        }

        foreach ($this->sealer->imageOf(self::selectionOf($work)) as $image) {
            $this->jobs->dispatch(ProposeStoredLines::of($image->id, $unapproved));
        }

        throw ToolkitRefused::linesUnapproved($unapproved);
    }

    /**
     * The steps of lines the work may not run. Toolkits that were built before go on being built with the lines they
     * had, unless those are known to be an agent's.
     *
     * @param  BuildWork  $work
     * @return list<FrozenEntryData>
     */
    private function unapprovedOf(BuildWork $work): array
    {
        if (ToolkitBuild::query()->forSelection(self::selectionOf($work))->published()->exists()) {
            return $this->unapproved->readKnown($work->lineSteps);
        }

        return $this->unapproved->read($work->lineSteps);
    }

    /**
     * The toolkits the work builds, by their digest.
     */
    private static function selectionOf(BuildWork $work): string
    {
        return ToolkitBuild::query()->findOrFail($work->buildId)->selection_digest;
    }

    /**
     * Collects the pieces Docker printed, unless the worker has to stop.
     */
    private static function receive(RunToolkitBuild $job, CollectedOutput $printed, string ...$pieces): void
    {
        $job->assertGoesOn();

        foreach ($pieces as $piece) {
            $printed->add($piece);
        }
    }

    /**
     * Puts the build back in the queue without a result.
     */
    private function giveBack(BuildWork $work): void
    {
        $this->commands->dispatch(new ReturnToolkitBuildCommand($work->buildId, $work->number, $work->worker()));
    }

    /**
     * Notifies the build that the attempt finished the install step.
     */
    private function finishStep(BuildWork $work, string $stepKey): void
    {
        $step = RecordAttemptStepData::from(['step' => $stepKey]);

        $this->commands->dispatch(new RecordBuildStepCommand($work->buildId, $work->number, $work->worker(), $step));
    }

    /**
     * Notifies the build how the attempt ended.
     */
    private function finish(BuildWork $work, AttemptEnd $end): void
    {
        $this->commands->dispatch(
            new FinishToolkitAttemptCommand($work->buildId, $work->number, $work->worker(), $end),
        );
    }

    /**
     * The end of an attempt that stopped, with what was printed last and why it stopped.
     */
    private static function stoppedBy(Throwable $reason, CollectedOutput $printed): AttemptEnd
    {
        $text = trim($printed->text()."\n".$reason->getMessage());
        $hasFailedInstall = in_array($reason::class, self::INSTALL_FAILURES, true);

        return AttemptEnd::stopped($hasFailedInstall, $text);
    }

    /**
     * Prepares nothing, as the assembly copies only from images.
     */
    private static function nothingToPrepare(): void {}
}
