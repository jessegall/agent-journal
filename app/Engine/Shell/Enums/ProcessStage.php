<?php

declare(strict_types=1);

namespace App\Engine\Shell\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Shell\Resources\ProcessResource;

/**
 * How far a process is, as a reader sees it: one that has its place in the line but did not start yet is starting, and
 * one that says it waits for something elsewhere is
 * waiting, and one that still runs after its stop was requested is stopping.
 */
enum ProcessStage: string
{
    use ComparesSelf;

    case Queued = 'queued';
    case Starting = 'starting';
    case Running = 'running';
    case Waiting = 'waiting';
    case Stopping = 'stopping';
    case Finished = 'finished';
    case Stopped = 'stopped';

    /**
     * How far the process is.
     */
    public static function of(ProcessResource $process): self
    {
        return match ($process->status) {
            ProcessStatus::Queued => self::Queued,
            ProcessStatus::Running => self::ofRunning($process),
            ProcessStatus::Finished => self::Finished,
            ProcessStatus::Stopped => self::Stopped,
        };
    }

    /**
     * How far a process is that has its place in the line and did not end.
     */
    private static function ofRunning(ProcessResource $process): self
    {
        return match (true) {
            $process->stopRequestedAt->isDefined() => self::Stopping,
            $process->startedAt->isEmpty() => self::Starting,
            $process->waitingSince->isDefined() => self::Waiting,
            default => self::Running,
        };
    }
}
