<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CauseSource;
use App\Engine\Bus\Data\ChainData;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Dto\RunOrigin;
use Illuminate\Container\Attributes\Scoped;

/**
 * Finds out what led to what an actor does now: the work already underway, and for an agent also what the domains say it
 * works on in its turn. What a person does by themselves has no cause, and costs no query.
 */
#[Scoped]
final readonly class CauseReader
{
    public function __construct(private CauseChain $chain, private CurrentRun $run, private Journal $journal) {}

    /**
     * What led to what the actor does now.
     *
     * @param  Actor  $actor
     * @param  list<ChainData>  $answered  what led to what it answers
     * @return Option<ChainData>
     */
    public function causeOf(Actor $actor, array $answered = []): Option
    {
        return $this->run->origin()
            ->map(fn (RunOrigin $origin): Option => $this->causeInRun($actor, $origin->runId, $answered))
            ->getOrCall($this->chain->current(...));
    }

    /**
     * What led to what the agent does in the run.
     *
     * @param  Actor  $actor
     * @param  string  $runId
     * @param  list<ChainData>  $answered  what led to what it answers
     * @return Option<ChainData>
     */
    public function causeInRun(Actor $actor, string $runId, array $answered = []): Option
    {
        $causes = [...$this->chain->current(), ...$answered];

        foreach ($this->journal->extensions()->implementing(CauseSource::class)->make() as $source) {
            $causes = [...$causes, ...$source->causesInRun($actor, $runId)];
        }

        foreach (Option::fromValue(array_first($causes)) as $chain) {
            foreach (array_slice($causes, 1) as $other) {
                $chain = $chain->joinedWith($other);
            }

            return new Some($chain->deeper());
        }

        return new None();
    }
}
