<?php

declare(strict_types=1);

namespace App\Http\Pages\Agents;

use App\Agents\Enums\AgentListFilter;
use App\Agents\Models\Agent;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\Agents\Resolvers\AgentReaderResolver;
use App\Http\Pages\Agents\Resolvers\AgentTabResolver;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\ListPageRowData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\ListPage\ListPage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Agents page: every agent that is not deleted and not a subagent, the active ones first, with an agent read beside
 * the list. Subagents show only under the agent that started them.
 *
 * @extends ListPage<Agent>
 */
#[TypeScript]
final class AgentsPage extends ListPage
{
    public const string COMPONENT = 'agents/Index';

    public const string ROUTE = 'agents.list';

    public const string AGENT_ROUTE = 'agents.agent';

    public function __construct(
        #[Hidden, FromContainer(AgentListItem::class)]
        public readonly AgentListItem $items,
        #[Resolver(AgentReaderResolver::class)]
        public readonly AgentReader|Optional $shown,
        #[Resolver(AgentTabResolver::class)]
        public readonly string $tab,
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

    protected function selectedKey(): string|null
    {
        if ($this->shown instanceof AgentReader) {
            return $this->shown->id;
        }

        return null;
    }

    protected function rowsOf(Collection $items): array
    {
        return array_values($items->map($this->rowOf(...))->all());
    }

    private function rowOf(Agent $agent): ListPageRowData
    {
        $href = route(self::AGENT_ROUTE, ['agent' => $agent->id], false);

        return $this->items->of($agent, $href);
    }
}
