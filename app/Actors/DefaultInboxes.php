<?php

declare(strict_types=1);

namespace App\Actors;

use App\Actors\Contracts\Actor;
use App\Actors\Contracts\ActorTypes;
use App\Actors\Contracts\DefaultInboxHolder;
use App\Messages\Exceptions\InboxUnavailable;
use App\Support\Reflection\Contracts\ReflectorFactory;

/**
 * Asks the actor a reference names for its default inbox: only an actor knows which inbox is its default.
 */
final readonly class DefaultInboxes
{
    public function __construct(private ActorTypes $types, private ReflectorFactory $reflectors) {}

    /**
     * @throws InboxUnavailable
     */
    public function idOf(ActorReference $actor): string
    {
        return $this->holderOf($actor)->defaultInboxId();
    }

    /**
     * The actor the reference names, as one that names a default inbox.
     *
     * @throws InboxUnavailable when the actor's type names no default inbox
     */
    public function holderOf(ActorReference $actor): Actor&DefaultInboxHolder
    {
        $class = $this->types->classOf($actor->actorType())->getOrThrow(InboxUnavailable::forActor($actor->id));

        if (! $this->reflectors->is($class, DefaultInboxHolder::class)) {
            throw InboxUnavailable::forActor($actor->id);
        }

        return $class::findHolder($actor->id);
    }
}
