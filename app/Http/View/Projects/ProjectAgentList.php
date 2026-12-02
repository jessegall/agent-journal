<?php

declare(strict_types=1);

namespace App\Http\View\Projects;

use App\Models\Agents\Agent;
use App\Models\Agents\AgentProjectChange;
use App\Models\Agents\AgentProjectGrant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of agents beside a project, with the page it is and how many there are.
 */
#[TypeScript]
final class ProjectAgentList extends Data
{
    /**
     * @param  list<ProjectAgentRow>  $agents
     */
    public function __construct(
        #[DataCollectionOf(ProjectAgentRow::class)]
        public readonly array $agents,
        public readonly int $page,
        public readonly int $lastPage,
    ) {}

    /**
     * The agents that work in the project, each with the access its grant there holds.
     *
     * @param  LengthAwarePaginator<int, Agent>  $page
     * @param  array<string, AgentProjectChange>  $changes
     */
    public static function inProject(LengthAwarePaginator $page, array $changes, string $projectId): self
    {
        $grants = self::grantsOf($page);

        return new self(
            array_map(
                fn (Agent $agent) => ProjectAgentRow::inProject(
                    $agent,
                    $changes[$agent->id] ?? null,
                    $grants[$agent->id][$projectId]->access,
                ),
                array_values($page->items()),
            ),
            $page->currentPage(),
            $page->lastPage(),
        );
    }

    /**
     * The agents that work elsewhere or nowhere, each with its grant in the project, off where it holds none.
     *
     * @param  LengthAwarePaginator<int, Agent>  $page
     */
    public static function outsideProject(LengthAwarePaginator $page, string $projectId): self
    {
        $grants = self::grantsOf($page);
        $changes = AgentProjectChange::findLatestOfAgents(self::idsOf($page));

        return new self(
            array_map(
                fn (Agent $agent) => ProjectAgentRow::outsideProject(
                    $agent,
                    $grants[$agent->id][$projectId] ?? null,
                    self::pendingIn($changes[$agent->id] ?? null, $projectId),
                ),
                array_values($page->items()),
            ),
            $page->currentPage(),
            $page->lastPage(),
        );
    }

    /**
     * The grants of the page's agents, by agent and then by project.
     *
     * @param  LengthAwarePaginator<int, Agent>  $page
     * @return array<string, array<string, AgentProjectGrant>>
     */
    private static function grantsOf(LengthAwarePaginator $page): array
    {
        return AgentProjectGrant::findOfAgents(self::idsOf($page));
    }

    /**
     * @param  LengthAwarePaginator<int, Agent>  $page
     * @return list<string>
     */
    private static function idsOf(LengthAwarePaginator $page): array
    {
        return array_values(array_map(fn (Agent $agent) => $agent->id, $page->items()));
    }

    /**
     * The agent's change when it still waits to move the agent into this project.
     */
    private static function pendingIn(AgentProjectChange|null $change, string $projectId): AgentProjectChange|null
    {
        if ($change === null || ! $change->isPending() || $change->project_id !== $projectId) {
            return null;
        }

        return $change;
    }
}
