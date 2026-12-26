<?php

declare(strict_types=1);

namespace App\Engine\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Instructions\Contracts\InstructionFilter;

/**
 * Reads which texts on the journal an actor does not get, by their keys. A skill the journal ships has such a key as
 * well.
 */
final readonly class RefusedKeyReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The keys of the texts any filter leaves out for the actor, such as its profile.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    public function refusedKeysFor(Actor $actor): array
    {
        return $this->journal->extensions()
            ->implementing(InstructionFilter::class)
            ->gather(static fn (InstructionFilter $filter): array => $filter->refusedKeys($actor));
    }
}
