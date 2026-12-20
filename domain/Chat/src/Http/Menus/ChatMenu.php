<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Options\Option;
use App\Http\Menus\Contracts\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Data\ChatActionsData;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Override;

/**
 * The menu of a chat: its actions, with Delete last; none for a chat that is gone.
 */
final readonly class ChatMenu implements ContextMenu, LazyMenu
{
    /**
     * The key.
     */
    public const string KEY = 'chat.chat';

    public function __construct(private InboxesApi $inboxes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return self::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        $filters = InboxFilters::all()->withPinned($request->actor);

        return $this->inboxes->find($request->subject, $filters)->map(self::menuOf(...));
    }

    /**
     * The chat's actions as a menu.
     */
    private static function menuOf(InboxContract $chat): MenuData
    {
        $actions = ChatActionsData::fromChat($chat);

        return MenuData::forSubject(self::KEY, $chat->id, [
            MenuGroupData::ofActions('related', $actions->actions),
            MenuGroupData::ofActions('tab', ChatActionsData::tabActionsOf($chat)),
            MenuGroupData::ofDelete($actions->delete),
        ], $actions->forms);
    }
}
