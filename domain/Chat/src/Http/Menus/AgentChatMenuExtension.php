<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Data\PageActionData;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Core\Actors\Contracts\ActorsApi;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Override;

/**
 * Adds Open chat as the main action of an agent, its newest chat or the page that starts a chat while it has none, and
 * Show activity and Show terminal, the panels of that chat, while it has one.
 */
final readonly class AgentChatMenuExtension implements MenuExtension
{
    public function __construct(
        private AgentsApi $agents,
        private ActorsApi $actors,
        private InboxesApi $inboxes,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function menuKey(): string
    {
        return RecordMenu::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        $agent = RecordReference::findInText($request->subject)
            ->filter(self::isAgent(...))
            ->flatMap($this->agentOf(...))
            ->filterNot(self::isNative(...));

        if ($agent->isEmpty()) {
            return $menu;
        }

        $chat = $this->chatOf($agent->get());
        $href = $chat->map(self::chatAddressOf(...))->getOrElse(route('chats.new'));
        $withChat = $menu->withLeadingAction(PageActionData::visit(__('chat.agent_chat.open_chat'), $href));

        return $chat->map(self::panelsOf(...))->map($withChat->withGroup(...))->getOrElse($withChat);
    }

    /**
     * Show activity and Show terminal, the panels of the chat.
     */
    private static function panelsOf(InboxContract $chat): MenuGroupData
    {
        $activity = PageActionData::visit(__('chat.agent_chat.show_activity'), route('chats.activity', $chat->id));
        $terminal = PageActionData::visit(__('chat.agent_chat.show_terminal'), route('chats.terminal', $chat->id));

        return MenuGroupData::ofActions('chat-panels', [$activity, $terminal]);
    }

    /**
     * The address of the chat.
     */
    private static function chatAddressOf(InboxContract $chat): string
    {
        return route('chats.show', $chat->id);
    }

    /**
     * Whether the agent's parent's own program started it, so it has no chat of its own.
     */
    private static function isNative(AgentContract $agent): bool
    {
        return $agent->isNative;
    }

    /**
     * Whether the record is an agent.
     */
    private static function isAgent(RecordReference $record): bool
    {
        return $record->isOf(Agent::class);
    }

    /**
     * The agent the record names.
     *
     * @param  RecordReference  $record
     * @return Option<AgentContract>
     */
    private function agentOf(RecordReference $record): Option
    {
        return $this->agents->find($record->id);
    }

    /**
     * The agent's newest chat; none while it has no chat.
     *
     * @param  AgentContract  $agent
     * @return Option<InboxContract>
     */
    private function chatOf(AgentContract $agent): Option
    {
        $actor = $this->actors->findOrFail($agent->actorId);

        $newest = InboxFilters::forActor($actor)->limit(1);

        return Option::fromValue($this->inboxes->findMany($newest)->first());
    }
}
