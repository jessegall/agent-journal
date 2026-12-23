<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

use App\Drivers\Exceptions\LockedFileMismatch;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverImageResolver;
use App\Engine\Sessions\Dto\SourceImage;
use Carbon\CarbonImmutable;
use Domain\Toolkits\Catalog\InstalledCatalogueReader;
use Domain\Toolkits\Commands\RecordToolkitAttempt\RecordToolkitAttemptCommand;
use Domain\Toolkits\Dto\AttemptObservation;
use Domain\Toolkits\Dto\BuildWork;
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
    /**
     * The build seconds.
     */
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
        $secret = Str::random(48);
        $release = $this->catalogue->digest();
        $observation = AttemptObservation::claim($job->version, $secret, $release);

        $this->commands->dispatch(new RecordToolkitAttemptCommand($job->buildId, $observation));

        $build = ToolkitBuild::query()->findOrFail($job->buildId);

        return $build->workOwnedBy($observation, $deadline);
    }

    /**
     * Installs the work's steps, assembles the image, checks its programs and reports the end; an install that failed for good, its files not
     * the reviewed ones included, ends the attempt as failed and anything else that stops it as interrupted.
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
        } catch (ArchiveRefused|ImageBuildFailed|ImageContextRefused|LockedFileMismatch|ReleaseFileRefused $failed) {
            $this->sendObservation($work, self::stoppedReport($work, $failed, $printed, true));

            throw $failed;
        } catch (Throwable $stopped) {
            $this->sendObservation($work, self::stoppedReport($work, $stopped, $printed, false));

            throw $stopped;
        }

        $this->sendObservation($work, AttemptObservation::built($work, $image->digest));
    }

    /**
     * The assembled image once each of its programs was run in it, with a report of each check.
     */
    private function checkedImage(BuildWork $work, CollectedOutput $printed): SourceImage
    {
        $image = $this->assembledImage($work, $printed);
        $driverProgram = $this->providers->of($work->provider)->executableName();

        foreach ($this->probes->verify($image, $work, $driverProgram) as $probe) {
            $this->sendObservation($work, AttemptObservation::checked($work, $probe));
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

            $this->sendObservation($work, AttemptObservation::stepFinished($work, $step->reference->key));
        }

        if ($sources === [] && $work->lineSteps === []) {
            return $provider;
        }

        $assembly = $this->renderer->assembly(self::nameFor($work), $provider, $sources, $work);
        $image = $this->images->obtain($assembly, $work->deadline, self::nothingToPrepare(...), $printed->add(...));

        foreach ($work->lineSteps as $step) {
            $this->sendObservation($work, AttemptObservation::stepFinished($work, $step->reference->key));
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
     * Sends a report of the attempt to its build.
     */
    private function sendObservation(BuildWork $work, AttemptObservation $observation): void
    {
        $this->commands->dispatch(new RecordToolkitAttemptCommand($work->buildId, $observation));
    }

    /**
     * The report of an attempt that stopped, with what was printed last and why it stopped.
     */
    private static function stoppedReport(
        BuildWork $work,
        Throwable $reason,
        CollectedOutput $printed,
        bool $hasFailedInstall,
    ): AttemptObservation {
        $text = trim($printed->text()."\n".$reason->getMessage());

        return AttemptObservation::stopped($work, $hasFailedInstall, $text);
    }

    /**
     * Prepares nothing, as the assembly copies only from images.
     */
    private static function nothingToPrepare(): void {}
}
