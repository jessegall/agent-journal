<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

use App\Drivers\Exceptions\ImageContextRefused;
use App\Drivers\Exceptions\LockedFileMismatch;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Sessions\Dto\ImagePart;
use App\Engine\Sessions\ProgramImages;
use Carbon\CarbonImmutable;
use Domain\Toolkits\Catalog\InstalledToolkitCatalog;
use Domain\Toolkits\Commands\RecordToolkitAttempt\RecordToolkitAttemptCommand;
use Domain\Toolkits\Dto\AttemptObservation;
use Domain\Toolkits\Dto\BuildWork;
use Domain\Toolkits\Exceptions\ArchiveRefused;
use Domain\Toolkits\Exceptions\ReleaseFileRefused;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitBuild;
use Illuminate\Support\Str;
use PhpOption\Option;
use Throwable;

/**
 * Builds the agent image of a queued build: claims it with a fresh secret, and for the worker that won installs each
 * step, assembles the image and reports every step and the end, all outside any transaction.
 */
final readonly class ToolkitImageInstaller
{
    private const int BUILD_SECONDS = 1800;

    public function __construct(
        private CommandBus $commands,
        private ProgramImages $images,
        private InstallStepRenderer $renderer,
        private AccountProviderRegistry $providers,
        private InstalledToolkitCatalog $catalog,
        private ToolkitProgramChecks $checks,
    ) {}

    /**
     * Claims the build at the version the job was handed, and gives the work of the attempt only when this worker won.
     *
     * @return Option<BuildWork>
     */
    public function claim(RunToolkitBuild $job): Option
    {
        $deadline = CarbonImmutable::now()->addSeconds(self::BUILD_SECONDS);
        $secret = Str::random(48);
        $release = $this->catalog->digest();
        $claim = AttemptObservation::claim($job->version, $secret, $release);

        $this->commands->dispatch(new RecordToolkitAttemptCommand($job->buildId, $claim));

        $build = ToolkitBuild::query()->findOrFail($job->buildId);

        return $build->workOwnedBy($claim, $deadline);
    }

    /**
     * Installs the work's steps, assembles the image, checks its programs and reports the end; an install that failed for good, its files not
     * the reviewed ones included, ends the attempt as failed and anything else that stops it as interrupted.
     *
     * @throws Throwable
     */
    public function execute(BuildWork $work): void
    {
        $printed = new CollectedOutput();

        try {
            $image = $this->assembledImage($work, $printed);
            $driverProgram = $this->providers->of($work->provider)->programName();

            foreach ($this->checks->verify($image, $work, $driverProgram) as $check) {
                $this->report($work, AttemptObservation::checked($work, $check));
            }
        } catch (ArchiveRefused|ImageBuildFailed|ImageContextRefused|LockedFileMismatch|ReleaseFileRefused $failed) {
            $this->report($work, self::stoppedReport($work, $failed, $printed, true));

            throw $failed;
        } catch (Throwable $stopped) {
            $this->report($work, self::stoppedReport($work, $stopped, $printed, false));

            throw $stopped;
        }

        $this->report($work, AttemptObservation::built($work, $image->digest));
    }

    /**
     * The driver's image with every step installed into it, each step reported as it is done.
     */
    private function assembledImage(BuildWork $work, CollectedOutput $printed): ImagePart
    {
        $provider = $this->images->providerImage($this->providers->of($work->provider));
        $parts = [];

        foreach ($work->steps as $step) {
            $plan = $this->renderer->plan($step, $work->platform);

            $parts[] = $this->images->obtain(
                $plan,
                $work->deadline,
                fn () => $this->renderer->prepare($step, $work->platform, $plan),
                $printed->add(...),
            );

            $this->report($work, AttemptObservation::stepFinished($work, $step->reference->key));
        }

        if ($parts === []) {
            return $provider;
        }

        $assembly = $this->renderer->assembly($provider, $parts, $work);

        return $this->images->obtain($assembly, $work->deadline, self::nothingToPrepare(...), $printed->add(...));
    }

    /**
     * Sends a report of the attempt to its build.
     */
    private function report(BuildWork $work, AttemptObservation $observation): void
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
        bool $installFailed,
    ): AttemptObservation {
        $text = trim($printed->text()."\n".$reason->getMessage());

        return AttemptObservation::stopped($work, $installFailed, $text);
    }

    /**
     * Prepares nothing, as the assembly copies only from images.
     */
    private static function nothingToPrepare(): void {}
}
