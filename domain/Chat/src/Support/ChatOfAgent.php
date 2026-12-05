<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Models\Agent;
use App\Http\Contracts\AgentConversationOpening;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\ListPage\Data\PageActionData;
use Domain\Chat\Http\Pages\Chat\ChatActivityPage;
use Domain\Chat\Http\Pages\Chat\ChatTerminalPage;

/**
 * The viewer's chat with an agent opens on that chat's own page, with the agent's terminal or recent activity beside it
 * as its other ways; with no such chat yet there is none to open.
 */
final readonly class ChatOfAgent implements AgentConversationOpening
{
    public const string OPEN = 'Open chat';

    public const string TERMINAL = 'Terminal';

    public const string ACTIVITY = 'Recent activity';

    public const string OPTIONS = 'More ways to open the chat';

    public function __construct(private ChatCatalogue $chats, private CurrentActor $actors) {}

    public function openingOf(string $agentId): PageActionData|null
    {
        $agent = ActorReference::ofClass(Agent::class, $agentId);
        $chat = $this->chats->existingOf([$this->actors->actor(), $agent]);

        if ($chat === null) {
            return null;
        }

        $address = route('chat.conversation', ['conversation' => $chat->id], false);
        $terminal = $this->childPageAddress(ChatTerminalPage::ROUTE, $chat->id, $agentId);
        $activity = $this->childPageAddress(ChatActivityPage::ROUTE, $chat->id, $agentId);

        $options = [
            PageActionData::visit(self::TERMINAL, $terminal, Icon::Terminal),
            PageActionData::visit(self::ACTIVITY, $activity, Icon::Activity),
        ];

        return PageActionData::visit(self::OPEN, $address, Icon::Speech)->withOptions($options, self::OPTIONS);
    }

    private function childPageAddress(string $route, string $chatId, string $agentId): string
    {
        $values = [
            'conversation' => $chatId,
            'agent' => $agentId,
        ];

        return route($route, $values, false);
    }
}
