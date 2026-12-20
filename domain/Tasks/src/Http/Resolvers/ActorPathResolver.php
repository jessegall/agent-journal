<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Resolvers;

use App\Http\AppContext\BreadcrumbData;
use App\Http\Scopes\RouteValue;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Illuminate\Http\Request;

/**
 * Gives the pages above the tasks of an actor: the agent they belong to, or the tasks of everyone.
 */
final readonly class ActorPathResolver
{
    public function __construct(private AgentsApi $agents, private Request $request) {}

    /**
     * The steps, the first page first.
     *
     * @return list<BreadcrumbData>
     */
    public function resolve(): array
    {
        $actorId = new RouteValue('actor')->of($this->request);

        foreach ($this->agents->findMany(AgentFilters::forActors($actorId)) as $agent) {
            return [
                BreadcrumbData::to(__('agents.title'), route('agents.index')),
                BreadcrumbData::to($agent->name, route('agents.show', $agent->id)),
            ];
        }

        return [BreadcrumbData::to(__('tasks.title'), route('tasks.index'))];
    }
}
