<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where the delivery of waiting messages to an agent's program stands: waiting for a turn, being handed over, or taken.
 * A delivery left being handed over by a turn that ended cannot say whether the program got it.
 */
enum TurnDeliveryStatus: string
{
    use ComparesSelf;

    case Waiting = 'waiting';
    case Sending = 'sending';
    case Accepted = 'accepted';

    /**
     * Whether a delivery of that status may get this one: never an earlier one, but any after it was accepted, as for a
     * message marked unread again.
     */
    public function canFollow(self $previous): bool
    {
        return $previous->is(self::Accepted) || $this->step() >= $previous->step();
    }

    /**
     * The place of the status in a delivery's way.
     */
    private function step(): int
    {
        return match ($this) {
            self::Waiting => 0,
            self::Sending => 1,
            self::Accepted => 2,
        };
    }
}
