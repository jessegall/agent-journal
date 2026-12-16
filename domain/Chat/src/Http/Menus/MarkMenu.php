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
use Domain\Chat\Support\MarkSummary;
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

    public function __construct(private InboxesApi $inboxes, private MarkSummary $summaries) {}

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
        $mark = ChatMark::query()->summaries()->whereKey($request->subject)->option();
        $isShown = fn (ChatMark $found): bool => $this->inboxes->shownInboxOf($request->actor, $found->inbox_id)->isDefined();

        return $mark->filter($isShown)->map($this->ofMark(...));
    }

    /**
     * The menu of the mark, whose Copy gives the title its line shows.
     */
    private function ofMark(ChatMark $mark): MenuData
    {
        $text = CopyTextMenuActionData::from(['text' => $this->summaries->title($mark)]);
        $copy = MenuItemData::action('copy', __('chat.mark_menu.copy'), $text, Icon::Copy);

        return MenuData::forSubject(self::KEY, $mark->id, [MenuGroupData::items('clipboard', [$copy])]);
    }
}
