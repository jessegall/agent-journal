<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Data\ListPageItemData;
use App\Http\Data\ListPagePagerData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatSubagentsData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Models\Agent;
use Override;

/**
 * Reads one page of the subagents started in the chat.
 *
 * @implements PageResolver<ChatSubagentsData>
 */
final readonly class ChatSubagentsDataResolver implements PageResolver
{
    /**
     * The most subagents one page lists.
     */
    private const int PAGE_SIZE_LIMIT = 25;

    public function __construct(private ChatRequest $request, private AgentsApi $agents) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ChatSubagentsData
    {
        $page = $this->agents->subagents($this->request->runSubject(), self::PAGE_SIZE_LIMIT);
        $agents = array_map(self::itemOf(...), $page->items());

        return ChatSubagentsData::from([
            'agents' => $agents,
            'pager' => ListPagePagerData::fromPaginator($page),
        ]);
    }

    /**
     * The subagent as the panel lists it.
     */
    private static function itemOf(Agent $agent): ListPageItemData
    {
        return $agent->toListItem();
    }
}
