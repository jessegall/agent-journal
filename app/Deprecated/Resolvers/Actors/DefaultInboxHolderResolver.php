<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Actors;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\Actor;
use App\Deprecated\Actors\Contracts\ActorTypeRegistry;
use App\Deprecated\Actors\Contracts\DefaultInboxHolder;
use App\Messages\Exceptions\InboxUnavailable;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Deprecated\Support\Resolver\AbstractResolver;

/**
 * The actor a reference names, as one that names its default inbox: only an actor knows which inbox is its default.
 *
 * @extends AbstractResolver<Actor & DefaultInboxHolder>
 *
 * @deprecated
 */
final class DefaultInboxHolderResolver extends AbstractResolver
{
    private function __construct(
        private readonly ActorReference $actor,
        private readonly ActorTypeRegistry $types,
        private readonly ReflectorFactory $reflectors,
    ) {}

    public static function forActor(ActorReference $actor): self
    {
        return self::construct(actor: $actor);
    }

    /**
     * @throws InboxUnavailable when the actor's type names no default inbox
     */
    public function resolve(): Actor&DefaultInboxHolder
    {
        return parent::resolve();
    }

    /**
     * @throws InboxUnavailable when the actor's type names no default inbox
     */
    protected function resolveValue(): Actor&DefaultInboxHolder
    {
        $unavailable = InboxUnavailable::forActor($this->actor->id);
        $class = $this->types->classOf($this->actor->actorType())->getOrThrow($unavailable);

        if (! $this->reflectors->is($class, DefaultInboxHolder::class)) {
            throw $unavailable;
        }

        return $class::findHolder($this->actor->id);
    }
}
