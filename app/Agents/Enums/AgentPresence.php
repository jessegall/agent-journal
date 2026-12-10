<?php

declare(strict_types=1);

namespace App\Agents\Enums;

/**
 * What Home says an agent is doing: working in a live session, idle, in the middle of a switch, failed to start
 * its replacement or to have its start claimed, or retired.
 *
 * @deprecated
 */
enum AgentPresence: string
{
    case Working = 'working';
    case Idle = 'idle';
    case Retired = 'retired';

    public static function of(bool $isRetired, bool $isLive): self
    {
        return match (true) {
            $isRetired => self::Retired,
            $isLive => self::Working,
            default => self::Idle,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Working => 'Working',
            self::Idle => 'Idle',
            self::Retired => 'Retired',
        };
    }
}
