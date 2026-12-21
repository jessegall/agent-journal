<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Options\Option;
use App\Http\Attributes\Dialog;
use App\Http\Menus\Attributes\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Data\ChatActionsData;
use Domain\Chat\Http\Dialogs\ChatPeopleDialog;
use Domain\Chat\Support\ChatAccess;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Override;

/**
 * The menu of a chat: its actions, with Delete last; none for a chat that is gone.
 */
#[Dialog(ChatPeopleDialog::class)]
#[ContextMenu(self::KEY)]
final readonly class ChatMenu implements LazyMenu
{
    /**
     * The key.
     */
    public const string KEY = 'chat.chat';

    public function __construct(private InboxesApi $inboxes, private ChatAccess $access) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        $filters = InboxFilters::all()->withMembers()->withPinned($request->actor)->withFavorite($request->actor);

        return Option::fromValue(
            $this->inboxes->findMany($filters->only($request->subject))->first(),
        )->filter(fn (InboxContract $chat): bool => $this->access->isOpenTo($chat->memberActorIds()))->map($this->menuOf(...));
    }

    /**
     * The chat's actions as a menu.
     */
    private function menuOf(InboxContract $chat): MenuData
    {
        if (! $this->access->mayWrite($chat->id)) {
            return MenuData::forSubject(self::KEY, $chat->id, [
                MenuGroupData::ofActions('related', ChatActionsData::forReader($chat)->actions),
                MenuGroupData::ofActions('tab', ChatActionsData::tabActionsOf($chat)),
            ]);
        }

        $actions = ChatActionsData::fromChat($chat);

        return MenuData::forSubject(self::KEY, $chat->id, [
            MenuGroupData::ofActions('related', $actions->actions),
            MenuGroupData::ofActions('tab', ChatActionsData::tabActionsOf($chat)),
            MenuGroupData::ofDelete($actions->delete),
        ], $actions->forms);
    }
}
