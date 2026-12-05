<?php

declare(strict_types=1);

namespace App\Http\Pages\Agents;

use App\Agents\Enums\AgentListFilter;
use App\Agents\Models\Agent;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\ListPage\Data\ListPageRowData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\ListPage\ListPage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Every Agents page: the list of agents that are not deleted and not subagents, the active ones first. Subagents show
 * only under the agent that started them. What fills the slot beside the list is each page's own.
 *
 * @extends ListPage<Agent>
 */
#[TypeScript]
abstract class AgentsPage extends ListPage
{
    public const string COMPONENT = 'agents/Index';

    public const string ROUTE = 'agents.list';

    /**
     * The agents page, with what it reads the agents from.
     */
    public function __construct(
        #[Hidden, FromContainer(AgentListItem::class)]
        public readonly AgentListItem $items,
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
            ->withListItemParts()
            ->lastWorkedFirst();
    }

    protected function searchProvider(): string
    {
        return AgentListSearch::class;
    }

    protected function filterType(): string
    {
        return AgentListFilter::class;
    }

    protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Profiles, 'No agents yet', 'The agents you start show here.');
    }

    protected function startNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Profiles, 'Agents', 'Choose an agent to read what it works on.');
    }

    protected function rowsOf(Collection $items): array
    {
        return array_values($items->map($this->rowOf(...))->all());
    }

    private function rowOf(Agent $agent): ListPageRowData
    {
        $href = route(AgentGeneralPage::ROUTE, ['agent' => $agent->id], false);

        return $this->items->of($agent, $href);
    }
}
