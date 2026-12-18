<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Enums\Icon;
use App\Http\TerminalMenus\Actions\Cancel;
use App\Http\TerminalMenus\Actions\GoOn;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * Conversations of a previous layout left their logins inside the project: their folders, and whether to remove them, with
 * keeping them focused first.
 */
#[Pregenerated('resources/terminal/offline/leftover-logins.json')]
final class LeftoverLoginsMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'leftover-logins';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return $this->text('title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.leftover_logins_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        $folder = TerminalMenuItemData::withoutAddress('{row.folder}', '{row.folder}', Icon::Terminal);
        $keep = $this->item('keep')->onSelect(new Cancel());
        $remove = $this->item('remove')->onSelect(new GoOn());

        return [
            Menu::header($this->title(), '{state.project}'),
            Menu::repeatedReport('folders', 'folders', $folder),
            Menu::confirm($this->text('question'), $this->text('removed'), $keep, $remove),
            Menu::questionKeys(),
        ];
    }
}
