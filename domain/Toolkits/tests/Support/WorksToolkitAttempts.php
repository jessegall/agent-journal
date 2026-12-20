<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Toolkits\Catalog\InstalledCatalogueReader;
use Domain\Toolkits\Commands\RecordToolkitAttempt\RecordToolkitAttemptCommand;
use Domain\Toolkits\Commands\RetryToolkitBuild\RetryToolkitBuildCommand;
use Domain\Toolkits\Data\ProgramProbeData;
use Domain\Toolkits\Data\RetryToolkitBuildData;
use Domain\Toolkits\Dto\AttemptObservation;
use Domain\Toolkits\Enums\AttemptOperation;
use Domain\Toolkits\Enums\ProbeStatus;
use Domain\Toolkits\Models\ToolkitBuild;

/**
 * Reports a build worker's claim, checks and end through the command a worker uses.
 */
trait WorksToolkitAttempts
{
    /**
     * Claims the build at the version it is queued at now.
     */
    protected function claim(ToolkitBuild $build, string $secret): void
    {
        $this->claimAt($build, $build->refresh()->version, $secret);
    }

    /**
     * Claims the build as handed to a worker at the version.
     */
    protected function claimAt(ToolkitBuild $build, int $queuedVersion, string $secret): void
    {
        $this->sendObservation($build, 'claim', $queuedVersion, 0, $secret, false);
    }

    /**
     * Reports that the attempt finished the install step.
     */
    protected function finishStep(ToolkitBuild $build, int $number, string $secret, string $step): void
    {
        $this->sendObservation($build, 'checkpoint', 0, $number, $secret, false, step: new Some($step));
    }

    /**
     * Reports the check of one program of the tool in the attempt.
     */
    protected function probe(
        ToolkitBuild $build,
        int $number,
        string $secret,
        string $tool,
        ProbeStatus $status,
        bool $isEssential = false,
    ): void {
        $probe = new Some(
            ProgramProbeData::builder()
                ->key("{$tool}:{$tool}")
                ->isEssential($isEssential)
                ->tool($tool)
                ->alias($tool)
                ->expectedPath("/opt/exports/{$tool}")
                ->resolvedPath(new Some("/opt/exports/{$tool}"))
                ->status($status)
                ->exitCode(new Some(0))
                ->elapsedMs(20)
                ->droppedBytes(0)
                ->droppedLines(0)
                ->build(),
        );

        $this->sendObservation($build, 'checkpoint', 0, $number, $secret, false, $probe);
    }

    /**
     * Reports the end of the attempt with the image it made.
     */
    protected function finish(ToolkitBuild $build, int $number, string $secret, bool $hasFailedInstall = false): void
    {
        $this->sendObservation($build, 'finish', 0, $number, $secret, $hasFailedInstall);
    }

    /**
     * Retries the build at its version now.
     */
    protected function retryBuild(ToolkitBuild $build): void
    {
        $data = RetryToolkitBuildData::new($build->refresh()->version);

        $this->dispatch(new RetryToolkitBuildCommand($build->id, $data));
    }

    /**
     * Sends one report of a worker to the build.
     *
     * @param  ToolkitBuild  $build
     * @param  string  $operation
     * @param  int  $queuedVersion
     * @param  int  $number
     * @param  string  $secret
     * @param  Option<ProgramProbeData>  $probe
     * @param  bool  $hasFailedInstall
     * @param  Option<string>  $step
     * @return void
     */
    private function sendObservation(
        ToolkitBuild $build,
        string $operation,
        int $queuedVersion,
        int $number,
        string $secret,
        bool $hasFailedInstall,
        Option $probe = new None(),
        Option $step = new None(),
    ): void {
        $attemptOperation = AttemptOperation::from($operation);
        $release = $this->app->make(InstalledCatalogueReader::class)->digest();

        $observation = new AttemptObservation(
            operation: $attemptOperation,
            queuedVersion: $queuedVersion,
            number: $number,
            secret: $secret,
            release: $release,
            step: $step,
            probe: $probe,
            imageDigest: new Some('sha256:'.str_repeat('f', 64)),
            hasFailedInstall: $hasFailedInstall,
        );

        $this->dispatch(new RecordToolkitAttemptCommand($build->id, $observation));
    }
}
