<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Actors\ActorReference;
use App\Agents\Contracts\AgentRecordList;
use App\Agents\Data\AgentItemPageData;
use App\Agents\Models\Agent;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Inboxes\Models\Inbox;
use App\Support\NumberedPage;
use Domain\Chat\Support\ChatCatalogue;
use Illuminate\Database\Eloquent\Builder;

/**
 * The chats an agent takes part in, as the Chats tab of its page lists them, each a link to the chat.
 */
final readonly class AgentChatsList implements AgentRecordList
{
    public const string KEY = 'chats';

    public const string LABEL = 'Chats';

    public function key(): string
    {
        return self::KEY;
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
        return $this->chatsOf($agentId)->count();
    }

    public function pageOf(string $agentId, string $search, NumberedPage $page): AgentItemPageData
    {
        $matching = $this->chatsOf($agentId)->labelHolding($search);
        $total = $matching->clone()->count();
        $chats = $matching->newestFirst()->forPage($page->number, $page->size)->get();
        $items = array_values($chats->map($this->itemOf(...))->all());

        return AgentItemPageData::from(['items' => $items, 'total' => $total]);
    }

    /**
     * @return Builder<Inbox>
     */
    private function chatsOf(string $agentId): Builder
    {
        $agent = ActorReference::ofClass(Agent::class, $agentId);

        return ChatCatalogue::conversations()->attachedTo($agent);
    }

    private function itemOf(Inbox $chat): ListPageItemData
    {
        $resource = $chat->asResource();
        $href = route('chat.show', ['chat' => $resource->id], false);

        return new ListPageItemData(key: $resource->id, label: $resource->label, href: $href, icon: Icon::Speech);
    }
}
