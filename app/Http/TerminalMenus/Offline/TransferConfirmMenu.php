<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\Cancel;
use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\GoOn;
use App\Http\TerminalMenus\Actions\Next;
use App\Http\TerminalMenus\Contracts\MenuSection;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;

/**
 * The question on this machine before files move: this folder, what the move replaces, and keeping the files first.
 */
abstract class TransferConfirmMenu extends TerminalMenu
{
    /**
     * The folder, then the question with keeping the files first, and the keys.
     *
     * @param  string  $consequence
     * @param  TerminalMenuItemData  $keep
     * @param  TerminalMenuItemData  $move
     * @return list<MenuSection>
     */
    protected function confirmSections(
        string $consequence,
        TerminalMenuItemData $keep,
        TerminalMenuItemData $move,
    ): array {
        return [
            Menu::text([
                '{state.folder}',
            ]),
            Menu::confirm($this->title(), $consequence, $keep->onSelect(new Cancel()), $move->onSelect(new GoOn())),
            Menu::keys([new Choose(), new Next(), new Cancel()]),
        ];
    }
}
