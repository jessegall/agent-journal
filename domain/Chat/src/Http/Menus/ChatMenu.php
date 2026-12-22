<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Http\Attributes\Dialog;
use App\Http\Menus\Attributes\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Data\ChatActionsData;
use Domain\Chat\Http\Dialogs\ChatUsersDialog;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Chat\Support\ChatPreferences;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Override;

/**
 * The menu of a chat: its actions, with Delete last; none for a chat that is gone.
 */
#[ContextMenu(self::KEY)]
#[Dialog(ChatUsersDialog::class)]
final readonly class ChatMenu implements LazyMenu
{
    /**
     * The key.
     */
    public const string KEY = 'chat.chat';

    public function __construct(private InboxesApi $inboxes, private ChatPolicy $policy) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        $filters = InboxFilters::all()->withMembers();

        return Option::fromValue(
            $this->inboxes->findMany($filters->only($request->subject))->first(),
        )->filter(
            fn (InboxContract $chat): bool => $this->policy->view($chat->id),
        )->map($this->menuOf(?, $request->actor));
    }

    /**
     * The chat's actions as a menu.
     */
    private function menuOf(InboxContract $chat, Actor $actor): MenuData
    {
        $preferences = ChatPreferences::ofChats($actor, [$chat->id])->get($chat->id);
        $isFavorite = $preferences?->is_favorite ?? false;
        $isPinned = $preferences?->isPinned() ?? false;
        $tabs = ChatActionsData::tabActionsOf($chat, $isPinned);

        if (! $this->policy->write($chat->id)) {
            return MenuData::forSubject(self::KEY, $chat->id, [
                MenuGroupData::ofActions('related', ChatActionsData::forReader($chat, $isFavorite)->actions),
                MenuGroupData::items('tab', $tabs),
            ]);
        }

        $actions = ChatActionsData::fromChat($chat, $isFavorite);

        return MenuData::forSubject(self::KEY, $chat->id, [
            MenuGroupData::ofActions('related', $actions->actions),
            MenuGroupData::items('tab', $tabs),
            MenuGroupData::ofDelete($actions->delete),
        ], $actions->forms);
    }
}
