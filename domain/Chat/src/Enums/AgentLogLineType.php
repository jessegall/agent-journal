<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

/**
 * What one line of an agent's technical log notifies: its start asked, refused or ended, a host process started or
 * ended, a turn request or a turn opened or failed.
 *
 * @deprecated
 */
enum AgentLogLineType: string
{
    case StartRequested = 'start-asked';
    case StartRefused = 'start-refused';
    case StartEnded = 'start-ended';
    case ProcessStarted = 'process-started';
    case ProcessEnded = 'process-ended';
    case ProcessFailed = 'process-failed';
    case TurnRequested = 'turn-requested';
    case TurnRequestFailed = 'turn-request-failed';
    case TurnOpened = 'turn-opened';
    case TurnFailed = 'turn-failed';
    case TurnInterrupted = 'turn-interrupted';
    case Retrying = 'retrying';
    case Abandoned = 'abandoned';

    public function isFailure(): bool
    {
        return in_array(
            $this,
            [self::StartRefused, self::ProcessFailed, self::TurnRequestFailed, self::TurnFailed, self::Abandoned],
            true,
        );
    }

    /**
     * The line's words as the chat shows them.
     */
    public function title(): string
    {
        return match ($this) {
            self::StartRequested => 'Start asked',
            self::StartRefused => 'Start refused',
            self::StartEnded => 'Ended',
            self::ProcessStarted => 'Process started',
            self::ProcessEnded => 'Process ended',
            self::ProcessFailed => 'Process failed',
            self::TurnRequested => 'Turn requested',
            self::TurnRequestFailed => 'Turn request failed',
            self::TurnOpened => 'Turn opened',
            self::TurnFailed => 'Turn failed',
            self::TurnInterrupted => 'Turn stopped',
            self::Retrying => 'Retrying',
            self::Abandoned => 'Abandoned',
        };
    }
}
