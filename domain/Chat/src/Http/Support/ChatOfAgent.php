<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Agents\Models\Agent;
use App\Deprecated\Http\ChildPages\ChildPagePropertyReader;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Http\Pages\ChildPages\Contracts\PageActionSource;
use App\Deprecated\Http\Pages\ListPage\Data\PageActionData;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\Models\Inbox;
use Domain\Chat\Http\Pages\Agents\Sheets\AgentActivitySheetPage;
use Domain\Chat\Http\Pages\Agents\Sheets\AgentTerminalSheetPage;

/**
 * The viewer's chat with an agent opens on that chat's own page; its other ways open the agent's terminal or recent
 * activity in a sheet beside the agent's own page. With no such chat yet there is none to open.
 *
 * @deprecated
 */
final readonly class ChatOfAgent implements PageActionSource
{
    public const string OPEN = 'Open chat';

    public const string TERMINAL = 'Terminal';

    public const string ACTIVITY = 'Recent activity';

    public const string OPTIONS = 'More ways to open the chat';

    public function __construct(private CurrentActor $actors, private ChildPagePropertyReader $properties) {}

    public function actionsFor(string $targetId): array
    {
        $agent = ActorReference::ofClass(Agent::class, $targetId);
        $members = InboxMemberGroup::of([$this->actors->actor(), $agent]);
        $existing = MemberChatResolver::of($members)->resolve();

        return $existing->map(fn (Inbox $chat) => $this->actionsOfChat($chat, $targetId))->getOrElse([]);
    }

    /**
     * Opening the chat, with the agent's terminal and activity behind its caret.
     *
     * @return list<PageActionData>
     */
    private function actionsOfChat(Inbox $chat, string $targetId): array
    {
        $address = route('chat.show', ['chat' => $chat->id], false);
        $terminal = route(AgentTerminalSheetPage::ROUTE, ['agent' => $targetId], false);
        $activity = route(AgentActivitySheetPage::ROUTE, ['agent' => $targetId], false);
        $terminalSelection = $this->properties->selectedBySibling(AgentTerminalSheetPage::class);
        $activitySelection = $this->properties->selectedBySibling(AgentActivitySheetPage::class);

        $options = [
            PageActionData::visitSibling(self::TERMINAL, $terminal, $terminalSelection, Icon::Terminal),
            PageActionData::visitSibling(self::ACTIVITY, $activity, $activitySelection, Icon::Activity),
        ];

        return [PageActionData::visit(self::OPEN, $address, Icon::Speech)->withOptions($options, self::OPTIONS)];
    }
}
