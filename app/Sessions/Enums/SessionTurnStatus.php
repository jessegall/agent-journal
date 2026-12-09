<?php

declare(strict_types=1);

namespace App\Sessions\Enums;

/**
 * Where one turn's physical attempt stands: reserved before its container starts, running, exited, or failed.
 */
enum SessionTurnStatus: string
{
    case Reserved = 'reserved';
    case Running = 'running';
    case Exited = 'exited';
    case Failed = 'failed';

    public function isLive(): bool
    {
        return $this === self::Reserved || $this === self::Running;
    }

    /**
     * How a turn in this status shows its thinking: still coming, ended with the turn, or cut off.
     */
    public function thinkingStatus(): TurnThinkingStatus
    {
        return match ($this) {
            self::Reserved, self::Running => TurnThinkingStatus::Active,
            self::Exited => TurnThinkingStatus::Completed,
            self::Failed => TurnThinkingStatus::Interrupted,
        };
    }
}
