<?php

declare(strict_types=1);

namespace App\Http\View\Projects;

use App\Models\Agents\Agent;
use App\Models\Agents\AgentProjectChange;
use Illuminate\Pagination\LengthAwarePaginator;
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
     * @param  LengthAwarePaginator<int, Agent>  $page
     * @param  array<string, AgentProjectChange>  $changes
     */
    public static function fromPage(LengthAwarePaginator $page, array $changes): self
    {
        return new self(
            array_map(
                fn (Agent $agent) => ProjectAgentRow::fromAgent($agent, $changes[$agent->id] ?? null),
                $page->items(),
            ),
            $page->currentPage(),
            $page->lastPage(),
        );
    }
}
