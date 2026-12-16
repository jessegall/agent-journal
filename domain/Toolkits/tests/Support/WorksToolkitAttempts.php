<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Support;

use Domain\Toolkits\Catalog\InstalledToolkitCatalog;
use Domain\Toolkits\Commands\RecordToolkitAttempt\RecordToolkitAttemptCommand;
use Domain\Toolkits\Commands\RetryToolkitBuild\RetryToolkitBuildCommand;
use Domain\Toolkits\Data\ProgramCheckData;
use Domain\Toolkits\Data\RetryToolkitBuildData;
use Domain\Toolkits\Dto\AttemptObservation;
use Domain\Toolkits\Models\ToolkitBuild;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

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
        $this->report($build, 'claim', $queuedVersion, 0, $secret, None::create(), false);
    }

    /**
     * Reports the check of one program of the tool in the attempt.
     */
    protected function check(
        ToolkitBuild $build,
        int $number,
        string $secret,
        string $tool,
        string $status,
        bool $essential = false,
    ): void {
        $check = new Some(ProgramCheckData::from([
            'key' => "{$tool}:{$tool}",
            'essential' => $essential,
            'tool' => $tool,
            'alias' => $tool,
            'expectedPath' => "/opt/exports/{$tool}",
            'resolvedPath' => new Some("/opt/exports/{$tool}"),
            'status' => $status,
            'exitCode' => new Some(0),
            'elapsedMs' => 20,
            'tail' => '',
            'droppedBytes' => 0,
            'droppedLines' => 0,
        ]));

        $this->report($build, 'checkpoint', 0, $number, $secret, $check, false);
    }

    /**
     * Reports the end of the attempt with the image it made.
     */
    protected function finish(ToolkitBuild $build, int $number, string $secret, bool $installFailed = false): void
    {
        $this->report($build, 'finish', 0, $number, $secret, None::create(), $installFailed);
    }

    /**
     * Retries the build at its version now.
     */
    protected function retryBuild(ToolkitBuild $build): void
    {
        $data = RetryToolkitBuildData::from(['version' => $build->refresh()->version]);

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
     * @param  Option<ProgramCheckData>  $check
     * @param  bool  $installFailed
     * @return void
     */
    private function report(
        ToolkitBuild $build,
        string $operation,
        int $queuedVersion,
        int $number,
        string $secret,
        Option $check,
        bool $installFailed,
    ): void {
        $observation = AttemptObservation::from([
            'operation' => $operation,
            'queuedVersion' => $queuedVersion,
            'number' => $number,
            'secret' => $secret,
            'release' => $this->app->make(InstalledToolkitCatalog::class)->digest(),
            'step' => None::create(),
            'check' => $check,
            'imageDigest' => new Some('sha256:'.str_repeat('f', 64)),
            'installFailed' => $installFailed,
        ]);

        $this->dispatch(new RecordToolkitAttemptCommand($build->id, $observation));
    }
}
