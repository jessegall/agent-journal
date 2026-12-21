<?php

declare(strict_types=1);

namespace App\Engine\Shell\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Whether a process is queued, running, finished or stopped.
 */
enum ProcessStatus: string
{
    use ComparesSelf;
    case Queued = 'queued';
    case Running = 'running';
    case Finished = 'finished';
    case Stopped = 'stopped';

    /**
     * The statuses of processes that may still do work.
     *
     * @return list<self>
     */
    public static function pending(): array
    {
        return [self::Queued, self::Running];
    }

    /**
     * Whether the process can still do work.
     */
    public function isPending(): bool
    {
        return $this->isOneOf(...self::pending());
    }
}
