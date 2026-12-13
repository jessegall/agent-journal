<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Enums\Icon;
use App\Http\Menus\Actions\CopyTextMenuActionData;
use App\Http\Menus\Contracts\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\InboxesApi;
use Override;
use PhpOption\Option;

/**
 * The menu of one mark of a chat: Copy mark text, with the line the mark shows; none for a mark in a chat the viewer is
 * not shown.
 */
final readonly class MarkMenu implements ContextMenu, LazyMenu
{
    public const string KEY = 'chat.mark';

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
        $mark = ChatMark::query()->whereKey($request->subject)->option();

        return $mark->filter(fn (ChatMark $found): bool => $this->inboxes->shownInboxOf($request->actor, $found->inbox_id)->isDefined())->map(self::ofMark(...));
    }

    /**
     * The menu of the mark.
     */
    private static function ofMark(ChatMark $mark): MenuData
    {
        $text = CopyTextMenuActionData::from(['text' => $mark->text()]);
        $copy = MenuItemData::action('copy', __('chat.mark_menu.copy'), $text, Icon::Copy);

        return MenuData::forSubject(self::KEY, $mark->id, [MenuGroupData::items('clipboard', [$copy])]);
    }
}
