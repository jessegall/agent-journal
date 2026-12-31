<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Contracts;

use App\Engine\Options\Option;
use App\Engine\Triggers\Dto\MessageFacts;

/**
 * Has a line go with messages an actor is given, about what their words ask of it.
 */
interface MessageCue
{
    /**
     * The line that goes with the messages; none when their words ask nothing.
     *
     * @param  string  $actorId
     * @param  list<MessageFacts>  $shown
     * @return Option<string>
     */
    public function lineFor(string $actorId, array $shown): Option;
}
