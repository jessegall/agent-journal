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
     * Sends the actor the text of a script outside such an answer.
     */
    public function send(string $actorId, ScriptDeliveryData $delivery, string $text): void;
}
