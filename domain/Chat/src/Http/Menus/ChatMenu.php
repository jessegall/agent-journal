<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Attributes\Dialog;
use App\Http\Menus\Attributes\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use App\Http\Screens\Contracts\ChildCardRegistry;
use App\Http\Screens\Data\ChildCardData;
use Domain\Chat\Data\ChatActionsData;
use Domain\Chat\Data\ChatTabData;
use Domain\Chat\Http\Dialogs\ChatUsersDialog;
use Domain\Chat\Http\Layouts\ChatCard;
use Domain\Chat\Http\Menus\Actions\SearchChatMenuActionData;
use Domain\Chat\Models\ChatPreference;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Chat\Support\ChatPreferences;
use Domain\Chat\Support\ChatTabReader;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Http\Request;
use Override;

/**
 * The menu of a chat: opening it over the page, its cards that have no button in the bar, its actions, and Delete last;
 * none for a chat that is gone.
 */
#[ContextMenu(self::KEY)]
#[Dialog(ChatUsersDialog::class)]
final readonly class ChatMenu implements LazyMenu
{
    public const string KEY = 'chat.chat';

    /**
     * The part of the address that names the chat of a page.
     */
    private const string PAGE_CHAT = 'inbox';

    public function __construct(
        private InboxesApi $inboxes,
        private ChatPolicy $policy,
        private ChildCardRegistry $cards,
        private ChatTabReader $chatTabs,
        private Request $page,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        $filters = InboxFilters::all()->withMembers();

        return $this->inboxes->findFirst($filters->only($request->subject))->filter(
            fn (InboxContract $chat): bool => $this->policy->view($chat->id),
        )->map($this->menuOf(?, $request->actor));
    }

    /**
     * The chat's actions as a menu.
     */
    private function menuOf(InboxContract $chat, Actor $actor): MenuData
    {
        $preferences = Option::fromValue(ChatPreferences::ofChats($actor, [$chat->id])->get($chat->id));
        $isFavorite = $preferences->filter(static fn (ChatPreference $kept): bool => $kept->is_favorite)->isDefined();
        $isPinned = $preferences->filter(static fn (ChatPreference $kept): bool => $kept->isPinned())->isDefined();
        $tabs = ChatActionsData::tabActionsOf($chat, $isPinned, $this->tabIdsOf($actor, $chat));
        $open = $this->openingOf($chat);
        $cards = ChatCardActions::groupOf($this->cardsInMenuOf($chat));

        if (! $this->policy->write($chat->id)) {
            return MenuData::forSubject(self::KEY, $chat->id, [
                ...$this->searchOf($chat),
                $open,
                $cards,
                MenuGroupData::ofActions(
                    MenuGroupData::RELATED,
                    ChatActionsData::forReader($chat, $isFavorite)->actions,
                ),
                MenuGroupData::items('tab', $tabs),
            ]);
        }

        $actions = $this->actionsFor($chat, $isFavorite);

        return MenuData::forSubject(self::KEY, $chat->id, [
            ...$this->searchOf($chat),
            $open,
            $cards,
            MenuGroupData::ofActions(MenuGroupData::RELATED, $actions->actions),
            MenuGroupData::items('tab', $tabs),
            MenuGroupData::ofDelete($actions->delete),
        ], $actions->forms);
    }

    /**
     * The chats of the viewer's tabs, in their order.
     *
     * @param  Actor  $actor
     * @param  InboxContract  $chat
     * @return list<string>
     */
    private function tabIdsOf(Actor $actor, InboxContract $chat): array
    {
        $tabs = $this->chatTabs->tabsOf($actor, $chat);

        return array_map(static fn (ChatTabData $tab): string => $tab->key, $tabs);
    }

    /**
     * Opening the chat over the page; on the page of the chat itself that is Undock.
     */
    private function openingOf(InboxContract $chat): MenuGroupData
    {
        if ($this->page->route(self::PAGE_CHAT) === $chat->id) {
            return MenuGroupData::items('open', [OpenChatMenuExtension::undockItemOf($chat->id)]);
        }

        return MenuGroupData::items('open', [OpenChatMenuExtension::itemOf($chat->id)]);
    }

    /**
     * Searching in the chat, on the page of the chat itself; none elsewhere.
     *
     * @param  InboxContract  $chat
     * @return list<MenuGroupData>
     */
    private function searchOf(InboxContract $chat): array
    {
        if ($this->page->route(self::PAGE_CHAT) !== $chat->id) {
            return [];
        }

        $action = SearchChatMenuActionData::from();
        $item = MenuItemData::action('search', __('chat.search.menu_label'), $action, Icon::Search);

        return [MenuGroupData::items('search', [$item->withShortcut('Ctrl+F')])];
    }

    /**
     * The cards of the chat that open from its menu.
     *
     * @param  InboxContract  $chat
     * @return list<ChildCardData>
     */
    private function cardsInMenuOf(InboxContract $chat): array
    {
        $cards = $this->cards->cardsOf(ChatCard::class, ['inbox' => $chat->id]);

        return collect($cards)
            ->filter(static fn (ChildCardData $card): bool => $card->isInMenu)
            ->values()
            ->all();
    }

    /**
     * The actions of the chat for the viewer.
     */
    private function actionsFor(InboxContract $chat, bool $isFavorite): ChatActionsData
    {
        if ($this->policy->update($chat->id)) {
            return ChatActionsData::fromChat($chat, $isFavorite);
        }

        return ChatActionsData::forMember($chat, $isFavorite);
    }
}
