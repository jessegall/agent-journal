<?php

declare(strict_types=1);

namespace App\Engine\Records\Contracts;

/**
 * An event whose record shows in the chat shared by its writer and its recipient.
 */
interface ActorChatMomentEvent extends MomentEvent
{
    /**
     * The actor that was notified of the record.
     */
    public string $actorId { get; }

    /**
     * The actor who wrote the record.
     */
    public string $writerActorId { get; }
}
