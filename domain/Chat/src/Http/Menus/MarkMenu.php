<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Options\Option;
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
use Override;

/**
 * The menu of one mark of a chat: Copy mark text, with the line the mark shows; none for a mark that is gone.
 */
final readonly class MarkMenu implements ContextMenu, LazyMenu
{
    /**
     * The key.
     */
    public const string KEY = 'chat.mark';

    public function __construct(private MarkSummary $summaries) {}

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
        return ChatMark::query()->summaries()->whereKey($request->subject)->option()->map($this->ofMark(...));
    }

    /**
     * The menu of the mark, whose Copy gives the title its line shows.
     */
    private function ofMark(ChatMark $mark): MenuData
    {
        $text = CopyTextMenuActionData::from(['text' => $this->summaries->title($mark->text(), $mark->usedTool())]);
        $copy = MenuItemData::action('copy', __('chat.mark_menu.copy'), $text, Icon::Copy);

        return MenuData::forSubject(self::KEY, $mark->id, [MenuGroupData::items('clipboard', [$copy])]);
    }
}
