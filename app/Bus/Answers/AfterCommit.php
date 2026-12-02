<?php

declare(strict_types=1);

namespace App\Bus\Answers;

use App\States\Contracts\Events\Event;

/**
 * A handler's fact that publishes after the physical commit, in its place in the unit's one ordered stream. It is an
 * answer part only: never dispatched, registered as an event, written into a receipt or handed to a listener.
 */
final readonly class AfterCommit
{
    public function __construct(public Event $event) {}
}
