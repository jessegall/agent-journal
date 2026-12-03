<?php

declare(strict_types=1);

namespace App\Http\View\Projects;

use App\Agents\Models\Agent;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of agents beside a project, with the page it is and how many there are.
 */
#[TypeScript]
final class ProjectAgentList extends Resource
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
     * The agents that work in the project.
     *
     * @param  LengthAwarePaginator<int, Agent>  $page
     */
    public static function inProject(LengthAwarePaginator $page): self
    {
        $rows = array_map(ProjectAgentRow::inProject(...), array_values($page->items()));

        return new self($rows, $page->currentPage(), $page->lastPage());
    }

    /**
     * The agents that work elsewhere or in scratch.
     *
     * @param  LengthAwarePaginator<int, Agent>  $page
     */
    public static function outsideProject(LengthAwarePaginator $page): self
    {
        $rows = array_map(ProjectAgentRow::outsideProject(...), array_values($page->items()));

        return new self($rows, $page->currentPage(), $page->lastPage());
    }
}
