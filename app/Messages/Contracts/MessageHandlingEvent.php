<?php

declare(strict_types=1);

namespace App\Messages\Contracts;

use App\States\Contracts\Events\Event;

/**
 * A step of the handling of a message: a grant made or delivered, or the handling moved on.
 *
 * @deprecated
 */
interface MessageHandlingEvent extends Event
{
    public string $messageId { get; }
}
