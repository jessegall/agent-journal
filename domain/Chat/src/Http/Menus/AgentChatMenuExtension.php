<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Records\RecordReference;
use App\Http\Data\PageActionData;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\InboxesApi;
use Override;
use PhpOption\Option;

/**
 * Adds Open chat as the main action of an agent: its newest chat, or the page that starts a chat while it has none.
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

        $href = $this->chatAddressOf($agent->get());

        return $menu->withLeadingAction(PageActionData::visit(__('chat.agent_chat.open_chat'), $href));
    }

    /**
     * Whether the agent's parent's own program started it, so it has no chat of its own.
     */
    private static function isNative(Agent $agent): bool
    {
        return $agent->isNative();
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
     * @return Option<Agent>
     */
    private function agentOf(RecordReference $record): Option
    {
        return $this->agents->find($record->id);
    }

    /**
     * The address of the agent's newest chat, or of the page that starts one.
     */
    private function chatAddressOf(Agent $agent): string
    {
        $actor = $this->actors->findOrFail($agent->actor_id);
        $chat = $this->inboxes->forActor($actor)->first();

        if ($chat === null) {
            return route('chats.new');
        }

        return route('chats.show', $chat->id);
    }
}
