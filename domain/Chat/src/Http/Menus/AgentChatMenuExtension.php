<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Reflection\Reflector;
use App\Http\Data\PageActionData;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Contracts\ChildScreenRegistry;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Override;

/**
 * Adds Open chat as the main action of an agent, its newest chat or the page that starts a chat while it has none, and
 * the panels of that chat that are no tab, such as Show activity, while it has one.
 */
#[ExtendsMenu(RecordMenu::KEY)]
final readonly class AgentChatMenuExtension implements MenuExtension
{
    public function __construct(
        private AgentsApi $agents,
        private InboxesApi $inboxes,
        private ChildScreenRegistry $screens,
        private Request $request,
    ) {}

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

        $chat = $this->chatOf($agent->get(), $request->actor);
        $href = $chat->map(self::chatAddressOf(...))->getOrElse(route('chats.new'));
        $withChat = $menu->withLeadingAction(PageActionData::visit(__('chat.agent_chat.open_chat'), $href));

        return $chat->map($this->panelsOf(...))->map($withChat->withGroup(...))->getOrElse($withChat);
    }

    /**
     * The panels of the chat that are no tab, such as Show activity, which open from here alone.
     */
    private function panelsOf(InboxContract $chat): MenuGroupData
    {
        $actions = [];

        foreach ($this->screens->childrenOf(ChatPanelPageLayout::class) as $page) {
            $screen = Reflector::of($page)->attribute(ChildScreen::class);

            if (! $screen->isTab && ! self::needsRecord($page)) {
                $label = __('chat.agent_chat.show_panel', ['panel' => Str::lower($screen->label())]);

                $actions[] = PageActionData::visit($label, route($screen->route, $chat->id));
            }
        }

        return MenuGroupData::ofActions('chat-panels', $actions);
    }

    /**
     * Whether the panel opens for one record of the chat, as its longer address says; no record is named here.
     *
     * @param  class-string  $page
     * @return bool
     */
    private static function needsRecord(string $page): bool
    {
        return Reflector::of($page)->hasAttribute(ChildAddress::class);
    }

    /**
     * Where the browser opens the chat.
     */
    private static function chatAddressOf(InboxContract $chat): string
    {
        return route('chats.show', $chat->id);
    }

    /**
     * Whether the agent's parent's own driver started it, so it has no chat of its own.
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
        return $this->agents->findById($record->id);
    }

    /**
     * The chat the menu opens: the one that stands open when the agent is in it, then the newest the agent has with who
     * asks, and last its newest with another, such as that of a child agent with its parent. None while it has no chat.
     *
     * @param  AgentContract  $agent
     * @param  Actor  $asker
     * @return Option<InboxContract>
     */
    private function chatOf(AgentContract $agent, Actor $asker): Option
    {
        $chats = InboxFilters::forActor($agent);
        $openIds = array_filter([(string) $this->request->route('inbox')]);
        $choices = [$chats->only($openIds), $chats->alsoWith($asker), $chats];

        foreach ($choices as $choice) {
            foreach ($this->inboxes->findFirst($choice->limit(1)) as $chat) {
                return new Some($chat);
            }
        }

        return new None();
    }
}
