<?php

declare(strict_types=1);

namespace App\Engine\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Instructions\Contracts\InstructionFilter;
use App\Engine\States\Contracts\CurrentWalk;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads which texts on the journal an actor does not get, by their keys. A skill the journal ships has such a key as
 * well.
 */
#[Scoped]
final readonly class RefusedKeyReader
{
    public function __construct(private Journal $journal, private CurrentWalk $walk) {}

    /**
     * The keys of the texts any filter leaves out for the actor, such as its profile.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    public function refusedKeysFor(Actor $actor): array
    {
        $key = 'refused-instruction-keys:'.$actor->actorId();

        return $this->walk->remember($key, fn (): array => $this->readFor($actor));
    }

    /**
     * The keys the filters leave out for the actor.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    private function readFor(Actor $actor): array
    {
        return $this->journal->extensions()
            ->implementing(InstructionFilter::class)
            ->gather(static fn (InstructionFilter $filter): array => $filter->refusedKeys($actor));
    }
}
