<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Enums;

use App\Deprecated\Sessions\Enums\SessionActivityStatus;
/**
 * Where a session's turn stands: none runs, its container is being made, the agent works in it, or it ended badly.
 *
 * @deprecated
 */
enum TurnStatus: string
{
    case Idle = 'idle';
    case Starting = 'starting';
    case Working = 'working';
    case Failed = 'failed';

    /**
     * How the agent's status shows this turn.
     */
    public function activity(): SessionActivityStatus
    {
        return match ($this) {
            self::Idle => SessionActivityStatus::Idle,
            self::Starting => SessionActivityStatus::Starting,
            self::Working => SessionActivityStatus::Working,
            self::Failed => SessionActivityStatus::Failed,
        };
    }
}
