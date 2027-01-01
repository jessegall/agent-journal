<?php

declare(strict_types=1);

namespace App\Http\Health;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Health\Dto\AgentStarts;
use App\Http\Data\Health\AgentActivityData;
use App\Http\Data\Health\AgentActivityRowData;
use Illuminate\Pagination\Paginator;

/**
 * Makes the page of the table of what agents do that the address asks for, with the names read at once.
 */
final readonly class AgentActivityPage
{
    /**
     * How many agents a page holds.
     */
    private const int PAGE_LIMIT = 40;

    private const string PAGE_NAME = 'activity';

    public function __construct(private ActorNameReader $names) {}

    /**
     * The page of the agents that the address asks for.
     *
     * @param  list<AgentStarts>  $agents
     * @return AgentActivityData
     */
    public function of(array $agents): AgentActivityData
    {
        $page = Paginator::resolveCurrentPage(self::PAGE_NAME);
        $shown = array_slice($agents, ($page - 1) * self::PAGE_LIMIT, self::PAGE_LIMIT + 1);

        return AgentActivityData::ofPage(
            new Paginator($this->rowsOf($shown), self::PAGE_LIMIT, $page, ['pageName' => self::PAGE_NAME]),
        );
    }

    /**
     * The rows of the agents.
     *
     * @param  list<AgentStarts>  $agents
     * @return list<AgentActivityRowData>
     */
    public function rowsOf(array $agents): array
    {
        $names = $this->names->namesOrGone(array_column($agents, 'actorId'));

        return array_map(
            static fn (AgentStarts $agent): AgentActivityRowData => new AgentActivityRowData(
                $agent->actorId,
                $names[$agent->actorId],
                $agent->starts,
            ),
            $agents,
        );
    }
}
