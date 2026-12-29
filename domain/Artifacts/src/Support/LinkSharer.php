<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\SignedInUserReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * Who may share by link: a person, by their own press in their own request.
 */
final readonly class LinkSharer
{
    public function __construct(private SignedInUserReader $signedIn) {}

    /**
     * Whether the actor is the person signed in to this request. An agent, a token, a machine, a job and somebody
     * acting as another never are.
     */
    public function isPerson(Actor $actor): bool
    {
        foreach ($this->signedIn->actingId() as $userId) {
            return $userId === $actor->actorId();
        }

        return false;
    }

    /**
     * The actor when it is the person signed in to this request; none for anyone else.
     *
     * @param  Actor  $actor
     * @return Option<Actor>
     */
    public function personOf(Actor $actor): Option
    {
        if ($this->isPerson($actor)) {
            return new Some($actor);
        }

        return new None();
    }
}
