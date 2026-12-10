<?php

declare(strict_types=1);

namespace App\Messages\Message;

use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Actors\Contracts\ActorSource;
use App\Messages\Contracts\MessageParticipantSource as MessageParticipantSourceContract;
use App\Messages\Contracts\MessageReceiver;
use App\Messages\Contracts\MessageSender;
use App\Messages\Exceptions\MessageParticipantRefused;

/**
 * The model behind the actor in hand, as the sender or the reader of messages; an actor that is neither is refused.
 *
 * @deprecated
 */
final readonly class MessageParticipantSource implements MessageParticipantSourceContract
{
    public function __construct(private ActorSource $actors) {}

    /**
     * @throws MessageParticipantRefused
     */
    public function sender(Actor $actor): MessageSender
    {
        $model = $this->modelOf($actor);

        if ($this->isMessageSender($model)) {
            return $model;
        }

        throw MessageParticipantRefused::cannotSend($actor->actorType());
    }

    /**
     * @throws MessageParticipantRefused
     */
    public function reader(Actor $actor): MessageSender&MessageReceiver
    {
        $model = $this->modelOf($actor);

        if (self::canReadMessages($model)) {
            return $model;
        }

        throw MessageParticipantRefused::cannotRead($actor->actorType());
    }

    private function modelOf(Actor $actor): Actor
    {
        $reference = ActorReference::of($actor);

        return $this->actors->get($reference);
    }

    /** @phpstan-assert-if-true MessageSender $model */
    private function isMessageSender(Actor $model): bool
    {
        return $model instanceof MessageSender;
    }

    /** @phpstan-assert-if-true =MessageSender&MessageReceiver $model */
    private static function canReadMessages(Actor $model): bool
    {
        return $model instanceof MessageSender && $model instanceof MessageReceiver;
    }
}
