<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Exceptions\ActorMissing;
use App\Engine\Actors\Exceptions\ActorRefused;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Log\Context\Repository;
use Override;

/**
 * Keeps who acts in Laravel's context, hidden from the logs: a job or queued listener acts as whoever queued it.
 */
#[Scoped]
final readonly class CurrentActor implements Contracts\CurrentActor
{
    private const string ACTOR_ID = 'acting_actor_id';

    private const string STANDS_IN = 'acting_actor_stands_in';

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
        return $this->actingId()->map($this->actors->actorOf(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actingId(): Option
    {
        return Option::fromValue($this->context->getHidden(self::ACTOR_ID));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actAs(Actor $actor): void
    {
        self::assertNotJournal($actor->actorId());

        $this->context->addHidden(self::ACTOR_ID, $actor->actorId());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actingAs(string $actorId, Closure $work): mixed
    {
        self::assertNotJournal($actorId);

        return $this->during($work, new Some($actorId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function standingInFor(string $actorId, Closure $work): mixed
    {
        $wasStandingIn = $this->isStandingIn();

        $this->context->addHidden(self::STANDS_IN, true);

        try {
            return $this->actingAs($actorId, $work);
        } finally {
            if (! $wasStandingIn) {
                $this->context->forgetHidden(self::STANDS_IN);
            }
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isStandingIn(): bool
    {
        return $this->context->getHidden(self::STANDS_IN) === true;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actingAsJournal(Closure $work): mixed
    {
        return $this->during($work, new Some(JournalActor::ID));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function withoutActor(Closure $work): mixed
    {
        return $this->during($work);
    }

    /**
     * Refuses the id of the journal, which only its own code acts as.
     */
    private static function assertNotJournal(string $actorId): void
    {
        if (JournalActor::hasId($actorId)) {
            throw ActorRefused::journalById();
        }
    }

    /**
     * Does the work as the actor, or as nobody for none, and acts as before once it is done.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @param  Option<string>  $actorId
     * @return TResult
     */
    private function during(Closure $work, Option $actorId = new None()): mixed
    {
        $before = $this->actingId();

        $this->become($actorId);

        try {
            return $work();
        } finally {
            $this->become($before);
        }
    }

    /**
     * Acts as the actor from now on, or as nobody for none.
     *
     * @param  Option<string>  $actorId
     */
    private function become(Option $actorId = new None()): void
    {
        $this->context->forgetHidden(self::ACTOR_ID);

        foreach ($actorId as $id) {
            $this->context->addHidden(self::ACTOR_ID, $id);
        }
    }
}
