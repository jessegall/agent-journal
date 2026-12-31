<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Triggers\Dto\MessageFacts;

/**
 * Messages were shown to an actor.
 */
final readonly class WordsShown implements BusMessage
{
    /**
     * @param  string  $actorId
     * @param  list<MessageFacts>  $shown  one for each message the actor did not write itself
     */
    public function __construct(public string $actorId, public array $shown) {}
}
