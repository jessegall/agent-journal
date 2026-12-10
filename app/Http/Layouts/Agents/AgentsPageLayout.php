<?php

declare(strict_types=1);

namespace App\Http\Layouts\Agents;

use App\Agents\Enums\AgentListFilter;
use App\Agents\Models\Agent;
use App\Drivers\DriverService;
use App\Http\Agents\AgentListSearch;
use App\Http\Dtos\ListSubject;
use App\Http\Enums\PageData;
use App\Http\Layouts\ListPage\ListPageLayout;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\View\Agents\AgentListItemData;
use App\Projects\Contracts\CurrentProject;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Every Agents page: the list of agents that are not deleted and not subagents, the active ones first. Subagents show
 * only under the agent that started them. What fills the slot beside the list is each page's own.
 *
 * @extends ListPageLayout<Agent>
 *
 * @deprecated
 */
#[TypeScript]
abstract class AgentsPageLayout extends ListPageLayout
{
    public const string COMPONENT = 'agents/Index';

    public const string ROUTE = 'agents.list';

    #[Hidden, FromContainer(AgentListSearch::class)]
    public AgentListSearch $search;

    #[Hidden, FromContainer(CurrentProject::class)]
    public CurrentProject $project;

    /**
     * The agents page, with what it reads the agents from.
     */
    public function __construct(
        #[Hidden, FromContainer(DriverService::class)]
        public readonly DriverService $drivers,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Agents';
    }

    protected function query(): Builder
    {
        return Agent::query()
            ->notDeleted()
            ->notSubagents()
            ->withListItemRelations()
            ->lastWorkedFirst();
    }

    protected function searchProvider(): AgentListSearch
    {
        return $this->search;
    }

    protected function filterType(): string
    {
        return AgentListFilter::class;
    }

    protected function listSubjects(): array
    {
        return [ListSubject::inSelection(PageData::AgentsList, $this->project->selection())];
    }

    protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Agents, 'No agents yet', 'The agents you start show here.');
    }

    protected function startNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Agents, 'Agents', 'Choose an agent to read what it works on.');
    }

    protected function itemsOf(Collection $items): array
    {
        return array_values($items->map(fn (Agent $agent) => AgentListItemData::fromAgent($agent, $this->drivers))->all());
    }
}
