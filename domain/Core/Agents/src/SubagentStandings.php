<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Domain\Core\Agents\Dto\SubagentStanding;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\SubagentProgressReader;
use Illuminate\Support\Collection;
use Override;

/**
 * Gives how each of the agents stands as a subagent, by its id, read in the same few queries however many there are. How far
 * one is, is read only when its work may go on; one that was given no work is left out.
 *
 * @implements ResultFormat<Collection<string, SubagentStanding>>
 */
final readonly class SubagentStandings implements ResultFormat
{
    public function __construct(private SubagentProgressReader $progress) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): Collection
    {
        /**
         * @var ResourceFilters<Agent> $filters
         * @var ModelQuery<Agent> $query
         */
        $progress = $this->progress->possiblyAtWorkAmong($filters->applyTo($query->clone()));
        $standings = [];

        foreach ($filters->recordsOf($query->forStandings()) as $agent) {
            $known = Option::fromArraysValue($progress, $agent->id)->map(SubagentStanding::ofProgress($agent, ?));

            foreach ($known->orElse(self::ofSettled($agent)) as $standing) {
                $standings[$agent->id] = $standing;
            }
        }

        return new Collection($standings);
    }

    /**
     * How a subagent stands whose work is over for sure: a native child as its host left it, and a journal subagent with
     * its report written. None for an agent that was given no work.
     *
     * @param  Agent  $agent
     * @return Option<SubagentStanding>
     */
    private static function ofSettled(Agent $agent): Option
    {
        foreach (Option::fromValue($agent->nativeOccurrence) as $occurrence) {
            return new Some(SubagentStanding::ofNative($agent, $occurrence));
        }

        return Option::when($agent->hasAssignment(), SubagentStanding::ofReported($agent));
    }
}
