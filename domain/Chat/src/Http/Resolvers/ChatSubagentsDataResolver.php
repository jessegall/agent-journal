<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Domains\Paginated;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Http\Data\ListPagePagerData;
use App\Http\Data\PanelItemData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatSubagentsData;
use Domain\Chat\Data\SubagentPanelItemData;
use Domain\Chat\Entries\AgentMessageItemReader;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\SubagentProgress;
use Illuminate\Support\Collection;
use Override;

/**
 * Reads one page of the subagents started in the chat, in the groups of their status.
 *
 * @implements PageResolver<ChatSubagentsData>
 */
final readonly class ChatSubagentsDataResolver implements PageResolver
{
    /**
     * The most subagents one page lists.
     */
    private const int PAGE_SIZE_LIMIT = 100;

    public function __construct(
        private ChatRequest $request,
        private AgentsApi $agents,
        private AgentMessageItemReader $messages,
        private DriverRegistry $drivers,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ChatSubagentsData
    {
        $filters = AgentFilters::startedIn($this->request->runSubject());
        $page = $this->agents->findMany($filters, new Paginated(self::PAGE_SIZE_LIMIT));
        $agents = new Collection($page->items());

        $subagentIds = $agents->pluck('actorId')->values()->all();
        $written = $page->currentPage() === 1 ? $this->messages->itemsOf($this->request->recordId(), $subagentIds) : [];

        return ChatSubagentsData::from([
            'items' => [...$this->itemsOf($agents), ...$written],
            'pager' => ListPagePagerData::fromPaginator($page),
        ]);
    }

    /**
     * The subagents as the items of the list, each opening beside the chat.
     *
     * @param  Collection<int, AgentContract>  $agents
     * @return list<PanelItemData>
     */
    private function itemsOf(Collection $agents): array
    {
        $progress = $this->agents->subagentProgressOf($agents->pluck('id')->values()->all());

        return $agents
            ->filter(static fn (AgentContract $agent): bool => array_key_exists($agent->id, $progress))
            ->map(fn (AgentContract $agent): PanelItemData => $this->itemOf($agent, $progress[$agent->id]))
            ->sortBy(static fn (PanelItemData $item): int => $item->groupPosition())
            ->values()
            ->all();
    }

    /**
     * The subagent as an item that opens it in the panel.
     */
    private function itemOf(AgentContract $agent, SubagentProgress $progress): PanelItemData
    {
        $address = route('chats.subagents.show', [
            'inbox' => $this->request->recordId(),
            'record' => $agent->id,
        ]);

        return SubagentPanelItemData::ofSubagent($agent, $progress, $this->drivers->markOf($agent->driver)->label, $address);
    }
}
