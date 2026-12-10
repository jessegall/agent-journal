<?php

declare(strict_types=1);

namespace App\Messages\Contracts;

use App\Actors\Contracts\Actor;
use App\Messages\Exceptions\MessageParticipantRefused;

/**
 * The model behind an actor as the sender or the reader of messages.
 *
 * @deprecated
 */
interface MessageParticipantSource
{
    /**
     * @throws MessageParticipantRefused when the actor is no sender of messages
     */
    public function sender(Actor $actor): MessageSender;

    /**
     * @throws MessageParticipantRefused when the actor is no reader of messages
     */
    public function reader(Actor $actor): MessageSender&MessageReceiver;
}
