<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Enums;

/**
 * What an automatic retry runs again: a wake, a turn open, a driver worker's report or a runtime's continuation.
 */
enum RetriedAction: string
{
    case TurnOpen = 'turn-open';
    case RequestTurn = 'request-turn';
    case WorkerReport = 'worker-report';
    case Continue = 'continue';

    public function label(): string
    {
        return match ($this) {
            self::TurnOpen => 'Turn open',
            self::RequestTurn => 'Turn request',
            self::WorkerReport => 'Progress report',
            self::Continue => 'Continue',
        };
    }

    /**
     * Whether a series of this action shows in the conversation while it waits and when it succeeds; the others show there
     * only when they give up, and their waits stay in the technical details.
     */
    public function isShownWhileWaiting(): bool
    {
        return $this === self::RequestTurn || $this === self::TurnOpen;
    }

    /**
     * The words of a retry that went through, such as Woke on retry 2 of 3.
     */
    public function succeededOn(string $retry): string
    {
        return match ($this) {
            self::TurnOpen => "Turn opened on retry {$retry}",
            self::RequestTurn => "Woke on retry {$retry}",
            self::WorkerReport => "Progress report sent on retry {$retry}",
            self::Continue => "Agent continued on retry {$retry}",
        };
    }

    /**
     * The words of a series that gave up after its last retry, with the failure it ended on.
     */
    public function abandonedAfter(int $retries, string $failure): string
    {
        return match ($this) {
            self::TurnOpen, self::RequestTurn => "{$this->label()} failed after {$retries} retries: {$failure}",
            self::WorkerReport => "Progress report failed after {$retries} retries",
            self::Continue => "Agent could not continue after {$retries} retries",
        };
    }
}
