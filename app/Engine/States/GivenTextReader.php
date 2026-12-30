<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Contracts\KnownFrameReader;
use App\Engine\States\Contracts\ToolCallerReader;

/**
 * Reads what an actor still holds of the texts it was given.
 */
final readonly class GivenTextReader
{
    public function __construct(private KnownFrameReader $frames, private ToolCallerReader $callers) {}

    /**
     * The mark of what the actor was given under the key; none when the text has to be given whole, as it has while a
     * native child works, which calls tools as the actor and does not share its context.
     *
     * @param  Actor  $actor
     * @param  string  $key
     * @return Option<string>
     */
    public function markOf(Actor $actor, string $key): Option
    {
        foreach ($this->frames->heldBy(GivenTextState::class, [$actor->actorId()]) as $state) {
            foreach ($state->markOf($key) as $mark) {
                return $this->markToGive($actor, $mark);
            }
        }

        return new None();
    }

    /**
     * The mark, unless an agent of the actor's own driver is at work.
     *
     * @param  Actor  $actor
     * @param  string  $mark
     * @return Option<string>
     */
    private function markToGive(Actor $actor, string $mark): Option
    {
        if ($this->callers->hasNativeAtWork($actor->actorId())) {
            return new None();
        }

        return new Some($mark);
    }
}
