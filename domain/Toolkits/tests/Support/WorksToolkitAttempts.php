<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Support;

use App\Engine\Options\Some;
use Domain\Toolkits\Catalogue\InstalledCatalogueReader;
use Domain\Toolkits\Commands\ClaimToolkitBuild\ClaimToolkitBuildCommand;
use Domain\Toolkits\Commands\FinishToolkitAttempt\FinishToolkitAttemptCommand;
use Domain\Toolkits\Commands\RecordBuildStep\RecordBuildStepCommand;
use Domain\Toolkits\Commands\RecordProgramProbe\RecordProgramProbeCommand;
use Domain\Toolkits\Commands\RetryToolkitBuild\RetryToolkitBuildCommand;
use Domain\Toolkits\Data\ProgramProbeData;
use Domain\Toolkits\Data\RecordAttemptStepData;
use Domain\Toolkits\Data\RetryToolkitBuildData;
use Domain\Toolkits\Dto\AttemptEnd;
use Domain\Toolkits\Dto\BuildWorker;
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
        $this->dispatch(new ClaimToolkitBuildCommand($build->id, $queuedVersion, $this->workerWith($secret)));
    }

    /**
     * Reports that the attempt finished the install step.
     */
    protected function finishStep(ToolkitBuild $build, int $number, string $secret, string $step): void
    {
        $data = RecordAttemptStepData::from(['step' => $step]);

        $this->dispatch(new RecordBuildStepCommand($build->id, $number, $this->workerWith($secret), $data));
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
        $probe = ProgramProbeData::builder()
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
            ->build();

        $this->dispatch(new RecordProgramProbeCommand($build->id, $number, $this->workerWith($secret), $probe));
    }

    /**
     * Reports the end of the attempt with the image it made.
     */
    protected function finish(ToolkitBuild $build, int $number, string $secret, bool $hasFailedInstall = false): void
    {
        $image = new Some('sha256:'.str_repeat('f', 64));
        $end = new AttemptEnd($hasFailedInstall, $image, sealDigest: new Some(str_repeat('5', 64)));

        $this->dispatch(new FinishToolkitAttemptCommand($build->id, $number, $this->workerWith($secret), $end));
    }

    /**
     * Claims the build and ends it with every check of the Search toolkit passed.
     */
    protected function passBuild(ToolkitBuild $build): void
    {
        $this->claim($build, 'secret-1');
        $this->probe($build, 1, 'secret-1', 'rg', ProbeStatus::Passed);
        $this->probe($build, 1, 'secret-1', 'fd', ProbeStatus::Passed);
        $this->finish($build, 1, 'secret-1');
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
     * A worker with the secret, under the release installed now.
     */
    protected function workerWith(string $secret): BuildWorker
    {
        return new BuildWorker($secret, $this->app->make(InstalledCatalogueReader::class)->digest());
    }
}
