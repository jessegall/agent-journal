<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

use App\Engine\Actors\Contracts\ActorType;
use Domain\Scripts\Data\ScriptDeliveryData;

/**
 * A type of actor a script runs for, such as an agent.
 */
interface ScriptRecipient extends ActorType
{
    /**
     * Whether an actor of this type reads the answer to its own hook call, so a script can write to it there.
     */
    public function readsReplies(): bool;

    /**
     * Sends the actor the text of a script outside such an answer.
     */
    public function send(string $actorId, ScriptDeliveryData $delivery, string $text): void;
}
