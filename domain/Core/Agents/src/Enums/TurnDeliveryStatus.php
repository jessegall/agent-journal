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
     * The place of the status in a delivery's way, which never goes back.
     */
    public function step(): int
    {
        return match ($this) {
            self::Waiting => 0,
            self::Sending => 1,
            self::Accepted => 2,
        };
    }
}
