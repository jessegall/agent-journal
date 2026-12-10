<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Deprecated\Actors\ActorReference;
use App\Agents\Contracts\AgentRecordList;
use App\Agents\Data\AgentItemPageData;
use App\Agents\Models\Agent;
use App\Deprecated\Http\LiveEventList;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Http\Pages\ListPage\Data\ListPageItemData;
use App\Inboxes\Models\Inbox;
use App\Deprecated\Support\NumberedPage;
use Domain\Chat\Dtos\Support\ActorChatSelection;
use Domain\Chat\Http\Resolvers\ActorChatResolver;
use Domain\Chat\Models\Chat;
use Illuminate\Support\Collection;

/**
 * The chats an agent takes part in, as the Chats tab of its page lists them, each a link to the chat.
 *
 * @deprecated
 */
final readonly class AgentChatsList implements AgentRecordList
{
    public const string KEY = 'chats';

    public const string LABEL = 'Chats';

    public function key(): string
    {
        return self::KEY;
    }

    public function changeEvent(): string
    {
        return LiveEventList::AGENT_ACTIVITY_NAME;
    }

    public function label(): string
    {
        return self::LABEL;
    }

    public function emptyNotice(): string
    {
        return 'No chats';
    }

    public function countOf(string $agentId): int
    {
        return $this->chatsOf($agentId, '')->count();
    }

    public function pageOf(string $agentId, string $search, NumberedPage $page): AgentItemPageData
    {
        $matching = $this->chatsOf($agentId, $search);
        $total = $matching->count();
        $chats = $matching->forPage($page->number, $page->size);
        $items = array_values($chats->map($this->itemOf(...))->all());

        return AgentItemPageData::from(['items' => $items, 'total' => $total]);
    }

    /**
     * @return Collection<int, Chat>
     */
    private function chatsOf(string $agentId, string $search): Collection
    {
        $agent = ActorReference::ofClass(Agent::class, $agentId);
        $selection = new ActorChatSelection($agent, $search);

        return ActorChatResolver::of($selection)->resolve();
    }

    private function itemOf(Inbox $chat): ListPageItemData
    {
        $resource = $chat->asResource();
        $href = route('chat.show', ['chat' => $resource->id], false);

        return ListPageItemData::link($resource->id, $resource->label, null, $href, Icon::Speech);
    }
}
