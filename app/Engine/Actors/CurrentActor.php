<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Exceptions\ActorMissing;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Closure;
use Illuminate\Log\Context\Repository;
use Override;

/**
 * Keeps who acts in Laravel's context, hidden from the logs: a job or queued listener acts as whoever queued it.
 */
final readonly class CurrentActor implements Contracts\CurrentActor
{
    /**
     * The actor id.
     */
    private const string ACTOR_ID = 'acting_actor_id';

    public function __construct(private Repository $context, private ActorResolver $actors) {}

    /**
     * The actor acting now; refused while none acts.
     */
    #[Override]
    public function actor(): Actor
    {
        return $this->acting()->getOrThrow(ActorMissing::nobodyActing());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function acting(): Option
    {
        return Option::fromValue($this->context->getHidden(self::ACTOR_ID))->map($this->actors->actorOf(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actAs(Actor $actor): void
    {
        $this->context->addHidden(self::ACTOR_ID, $actor->getKey());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actingAs(string $actorId, Closure $work): mixed
    {
        $actingId = $this->context->getHidden(self::ACTOR_ID);

        $this->context->addHidden(self::ACTOR_ID, $actorId);

        try {
            return $work();
        } finally {
            $this->restore(Option::fromValue($actingId));
        }
    }

    /**
     * Acts as the actor that acted before, or as nobody when nobody did.
     *
     * @param  Option<string>  $actorId
     */
    private function restore(Option $actorId = new None()): void
    {
        if ($actorId->isEmpty()) {
            $this->context->forgetHidden(self::ACTOR_ID);

            return;
        }

        $this->context->addHidden(self::ACTOR_ID, $actorId->get());
    }
}
