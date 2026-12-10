<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Watched;

use App\Engine\Docker\Contracts\DockerService as Docker;
use App\Engine\Docker\Dtos\ExecStart;
use App\Engine\Docker\Enums\GroupSignal;
use App\Deprecated\Processes\Models\ProcessRun;

/**
 * Ends a watched command's process group once its run is asked to stop: terminate first, then kill when the group
 * still runs two seconds later, each sent by a short exec of its own in the same container. A signal goes only while
 * the command's exec runs, so the group's leader, and with it the group's id, is still the command's.
 *
 * @deprecated
 */
final class WatchedStop
{
    private const int KILL_AFTER_SECONDS = 2;

    private int|null $terminatedAt = null;

    private bool $isKilled = false;

    public function __construct(
        private readonly Docker $docker,
        private readonly ProcessRun $run,
        private readonly string $containerId,
        private readonly string $execId,
    ) {}

    /**
     * Sends the next signal the stop needs, when the run is asked to stop and its command still runs.
     */
    public function advance(): void
    {
        $group = $this->run->refresh()->process_group_id;
        $isWanted = $group !== null && $this->run->isStopRequested() && ! $this->isKilled;

        if ($this->needsNoStopSignal($isWanted)) {
            return;
        }

        $this->advanceSignals($group);
    }

    private function signal(int $group, GroupSignal $signal): void
    {
        $signalExec = $this->docker->createExec($this->containerId, ExecStart::signalGroup($group, $signal));
        $this->docker->runDetachedExec($signalExec);
    }

    private function advanceSignals(int $group): void
    {
        if ($this->terminatedAt === null) {
            $this->signal($group, GroupSignal::Terminate);
            $this->terminatedAt = hrtime(true);

            return;
        }

        if ($this->shouldForceStop()) {
            $this->signal($group, GroupSignal::Kill);
            $this->isKilled = true;
        }
    }

    private function needsNoStopSignal(bool $isWanted): bool
    {
        return ! $isWanted || ! $this->docker->execState($this->execId)->isRunning;
    }

    private function shouldForceStop(): bool
    {
        return hrtime(true) - $this->terminatedAt >= self::KILL_AFTER_SECONDS * 1_000_000_000;
    }
}
