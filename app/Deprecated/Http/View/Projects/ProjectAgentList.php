<?php

declare(strict_types=1);

namespace App\Deprecated\Http\View\Projects;

use App\Agents\Models\Agent;
use App\Deprecated\Http\Pages\ListPage\Data\ListPagePagerData;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Http\View\Projects\ProjectAgentItem;

/**
 * One page of agents beside a project, with the page it is and how many there are.
 *
 * @deprecated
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
        public readonly ListPagePagerData $pager,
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

        return self::from(['agents' => $items, 'pager' => ListPagePagerData::fromPaginator($page)]);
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

        return self::from(['agents' => $items, 'pager' => ListPagePagerData::fromPaginator($page)]);
    }
}
