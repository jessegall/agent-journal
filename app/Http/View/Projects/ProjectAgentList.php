<?php

declare(strict_types=1);

namespace App\Http\View\Projects;

use App\Agents\Models\Agent;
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
     * @param  list<ProjectAgentItem>  $agents
     */
    public function __construct(
        #[DataCollectionOf(ProjectAgentItem::class)]
        public readonly array $agents,
        public readonly int $page,
        public readonly int $lastPage,
    ) {}

    /**
     * The agents that work in the project.
     *
     * @param  LengthAwarePaginator<int, Agent>  $page
     */
    public static function inProject(LengthAwarePaginator $page, string $projectId): self
    {
        $agents = array_values($page->items());
        $items = array_map(fn (Agent $agent) => ProjectAgentItem::inProject($agent, $projectId), $agents);

        return new self($items, $page->currentPage(), $page->lastPage());
    }

    /**
     * The agents that work elsewhere or in scratch.
     *
     * @param  LengthAwarePaginator<int, Agent>  $page
     */
    public static function outsideProject(LengthAwarePaginator $page): self
    {
        $agents = array_values($page->items());
        $items = array_map(ProjectAgentItem::outsideProject(...), $agents);

        return new self($items, $page->currentPage(), $page->lastPage());
    }
}
