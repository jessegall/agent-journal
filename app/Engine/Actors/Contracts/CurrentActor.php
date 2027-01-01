<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

use App\Engine\Options\Option;
use Closure;

/**
 * The actor the current request or job acts as.
 */
interface CurrentActor
{
    /**
     * The actor the journal acts as now.
     */
    public function actor(): Actor;

    /**
     * The actor acting now; none while nobody acts.
     *
     * @return Option<Actor>
     */
    public function acting(): Option;

    /**
     * The id of the actor acting now, without reading the actor; none while nobody acts.
     *
     * @return Option<string>
     */
    public function actingId(): Option;

    /**
     * Acts as the actor given from now on, as a test or a sign-in does; refused for the journal itself.
     */
    public function actAs(Actor $actor): void;

    /**
     * Does the work as another actor, such as an agent answering a user's message, and acts as before once it is done;
     * refused for the journal itself.
     *
     * @template TResult
     *
     * @param  string  $actorId
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function actingAs(string $actorId, Closure $work): mixed;

    /**
     * Does the work in the actor's name while the actor is not there, such as writing what an agent answered for a user.
     *
     * @template TResult
     *
     * @param  string  $actorId
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function standingInFor(string $actorId, Closure $work): mixed;

    /**
     * Whether the work is done in the name of an actor that is not there.
     */
    public function isStandingIn(): bool;

    /**
     * Does the work as the journal itself, such as the message of an automation, and acts as before once it is done.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function actingAsJournal(Closure $work): mixed;

    /**
     * Does the work as nobody, such as preparing a text an agent may get later, and acts as before once it is done.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function withoutActor(Closure $work): mixed;
}
