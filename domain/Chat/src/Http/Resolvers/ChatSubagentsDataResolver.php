<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Domains\Paginated;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Data\ListPagePagerData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatSubagentsData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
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
        $filters = AgentFilters::startedIn($this->request->runSubject());
        $page = $this->agents->findMany($filters, new Paginated(self::PAGE_SIZE_LIMIT))->through(self::itemOf(...));

        return ChatSubagentsData::from([
            'items' => $page->items(),
            'pager' => ListPagePagerData::fromPaginator($page),
        ]);
    }

    /**
     * The subagent as an item of the list, with what it runs on.
     */
    private static function itemOf(AgentContract $agent): ListPageItemData
    {
        return ListPageItemData::of(
            $agent->id,
            $agent->familyLabel,
            Icon::Agents,
            route('agents.show', $agent->id),
        )->withLine(self::lineOf($agent));
    }

    /**
     * What the subagent runs on.
     */
    private static function lineOf(AgentContract $agent): string
    {
        if ($agent->isNative) {
            return __('chat.pages.subagents.native_line');
        }

        return "{$agent->model->label()} · {$agent->effort->label()}";
    }
}
