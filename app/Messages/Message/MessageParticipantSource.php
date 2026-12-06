<?php

declare(strict_types=1);

namespace App\Messages\Message;

use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Actors\Contracts\ActorRepository;
use App\Messages\Contracts\MessageParticipantSource as MessageParticipantsContract;
use App\Messages\Contracts\MessageReceiver;
use App\Messages\Contracts\MessageSender;
use App\Messages\Exceptions\MessageParticipantRefused;

/**
 * The model behind the actor in hand, as the sender or the reader of messages; an actor that is neither is refused.
 * One request reads each actor's model once, as a bulk read raises a fact per message.
 */
final class MessageParticipantSource implements MessageParticipantsContract
{
    /**
     * @var array<string, Actor>
     */
    private array $models = [];

    public function __construct(private readonly ActorRepository $actors) {}

    /**
     * @throws MessageParticipantRefused
     */
    public function sender(Actor $actor): MessageSender
    {
        $model = $this->modelOf($actor);

        if ($model instanceof MessageSender) {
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

        if ($model instanceof MessageSender && $model instanceof MessageReceiver) {
            return $model;
        }

        throw MessageParticipantRefused::cannotRead($actor->actorType());
    }

    private function modelOf(Actor $actor): Actor
    {
        $reference = ActorReference::of($actor);

        return $this->models[$reference->text()] ??= $this->actors->get($reference);
    }
}
