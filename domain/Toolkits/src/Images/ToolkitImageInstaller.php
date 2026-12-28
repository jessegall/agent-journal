<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

use App\Drivers\Exceptions\LockedFileMismatch;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Exceptions\DriverImagePreparing;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverImageResolver;
use App\Engine\Sessions\Dto\SourceImage;
use Carbon\CarbonImmutable;
use Domain\Toolkits\Catalogue\InstalledCatalogueReader;
use Domain\Toolkits\Commands\ClaimToolkitBuild\ClaimToolkitBuildCommand;
use Domain\Toolkits\Commands\FinishToolkitAttempt\FinishToolkitAttemptCommand;
use Domain\Toolkits\Commands\RecordBuildStep\RecordBuildStepCommand;
use Domain\Toolkits\Commands\RecordProgramProbe\RecordProgramProbeCommand;
use Domain\Toolkits\Commands\ReturnToolkitBuild\ReturnToolkitBuildCommand;
use Domain\Toolkits\Data\RecordAttemptStepData;
use Domain\Toolkits\Dto\AttemptEnd;
use Domain\Toolkits\Dto\BuildWork;
use Domain\Toolkits\Dto\BuildWorker;
use Domain\Toolkits\Exceptions\ArchiveRefused;
use Domain\Toolkits\Exceptions\ImageContextRefused;
use Domain\Toolkits\Exceptions\ReleaseFileRefused;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitImage;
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
     * What the name of an image built only to test a tool starts with.
     */
    private const string TEST_NAME_PREFIX = 'journal-toolkit-test:';

    public function __construct(
        private CommandBus $commands,
        private DriverImageResolver $images,
        private InstallStepRenderer $renderer,
        private AccountProviderRegistry $providers,
        private InstalledCatalogueReader $catalogue,
        private ToolkitProbeRunner $probes,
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
        $worker = new BuildWorker(Str::random(48), $this->catalogue->digest());

        $this->commands->dispatch(new ClaimToolkitBuildCommand($job->buildId, $job->version, $worker));

        $build = ToolkitBuild::query()->findOrFail($job->buildId);

        return $build->workOwnedBy($worker, $deadline);
    }

    /**
     * Installs the work's steps, assembles the image, checks its programs and reports the end; an install that failed for good, its files not
     * the reviewed ones included, ends the attempt as failed and anything else that stops it as interrupted. While another
     * worker builds an image it needs, the build goes back in the queue.
     *
     * @param  BuildWork  $work
     *
     * @throws Throwable
     */
    public function execute(BuildWork $work): void
    {
        $printed = new CollectedOutput();

        try {
            $image = $this->checkedImage($work, $printed);
        } catch (DriverImagePreparing) {
            $this->commands->dispatch(new ReturnToolkitBuildCommand($work->buildId, $work->number, $work->worker()));

            return;
        } catch (ArchiveRefused|ImageBuildFailed|ImageContextRefused|LockedFileMismatch|ReleaseFileRefused $failed) {
            $this->finish($work, self::stoppedBy($failed, $printed, hasFailedInstall: true));

            throw $failed;
        } catch (Throwable $stopped) {
            $this->finish($work, self::stoppedBy($stopped, $printed, hasFailedInstall: false));

            throw $stopped;
        }

        $this->finish($work, AttemptEnd::built($image->digest));
    }

    /**
     * The assembled image once each of its programs was run in it, with a report of each check.
     */
    private function checkedImage(BuildWork $work, CollectedOutput $printed): SourceImage
    {
        $image = $this->assembledImage($work, $printed);
        $driverProgram = $this->providers->of($work->provider)->executableName();

        foreach ($this->probes->verify($image, $work, $driverProgram) as $probe) {
            $this->commands->dispatch(
                new RecordProgramProbeCommand($work->buildId, $work->number, $work->worker(), $probe),
            );
        }

        return $image;
    }

    /**
     * The driver's image with every step installed into it and its Dockerfile lines run, each step reported as it is
     * done and the steps of lines once the assembly that runs them is.
     */
    private function assembledImage(BuildWork $work, CollectedOutput $printed): SourceImage
    {
        $provider = $this->images->providerImage($this->providers->of($work->provider));
        $sources = [];

        foreach ($work->steps as $step) {
            $plan = $this->renderer->plan($step, $work->platform);

            $sources[] = $this->images->obtain(
                $plan,
                $work->deadline,
                fn () => $this->renderer->prepare($step, $work->platform, $plan),
                $printed->add(...),
            );

            $this->finishStep($work, $step->reference->key);
        }

        if ($sources === [] && $work->lineSteps === []) {
            return $provider;
        }

        $assembly = $this->renderer->assembly(self::nameFor($work), $provider, $sources, $work);
        $image = $this->images->obtain($assembly, $work->deadline, self::nothingToPrepare(...), $printed->add(...));

        foreach ($work->lineSteps as $step) {
            $this->finishStep($work, $step->reference->key);
        }

        return $image;
    }

    /**
     * What the assembled image is a build of: the image that asked for it, or else a test on the driver, whose builds
     * count together.
     */
    private static function nameFor(BuildWork $work): string
    {
        $selection = ToolkitBuild::query()->findOrFail($work->buildId)->selection_digest;

        return ToolkitImage::query()
            ->builtFrom($selection)
            ->oldest('id')
            ->option()
            ->map(static fn (ToolkitImage $image): string => $image->buildNameOn($work->provider))
            ->getOrElse(self::TEST_NAME_PREFIX.$work->provider);
    }

    /**
     * Tells the build that the attempt finished the install step.
     */
    private function finishStep(BuildWork $work, string $stepKey): void
    {
        $step = RecordAttemptStepData::from(['step' => $stepKey]);

        $this->commands->dispatch(new RecordBuildStepCommand($work->buildId, $work->number, $work->worker(), $step));
    }

    /**
     * Tells the build how the attempt ended.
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
    private static function stoppedBy(Throwable $reason, CollectedOutput $printed, bool $hasFailedInstall): AttemptEnd
    {
        $text = trim($printed->text()."\n".$reason->getMessage());

        return AttemptEnd::stopped($hasFailedInstall, $text);
    }

    /**
     * Prepares nothing, as the assembly copies only from images.
     */
    private static function nothingToPrepare(): void {}
}
