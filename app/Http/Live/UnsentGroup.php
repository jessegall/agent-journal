<?php

declare(strict_types=1);

namespace App\Http\Live;

use LogicException;

/**
 * A page listens for something that is never sent, such as an event itself in place of the group it belongs to.
 */
final class UnsentGroup extends LogicException
{
    /**
     * Refuses to listen for the class.
     */
    public static function listenedTo(string $class): self
    {
        return new self("{$class} is never sent: a page listens for an interface of the event, which extends BusMessage.");
    }
}
