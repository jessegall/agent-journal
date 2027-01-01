<?php

declare(strict_types=1);

namespace Domain\Demos\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where a demo stands.
 */
enum DemoState: string
{
    use ComparesSelf;

    case Made = 'made';
    case Starting = 'starting';
    case Running = 'running';
    case Idle = 'idle';
    case Stopped = 'stopped';
    case Failed = 'failed';
    case Deleted = 'deleted';

    /**
     * Whether a run is starting, running or idle.
     */
    public function isLive(): bool
    {
        return $this->isOneOf(self::Starting, self::Running, self::Idle);
    }
}
