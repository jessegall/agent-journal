<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\Cancel;
use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\GoOn;
use App\Http\TerminalMenus\Actions\Next;
use App\Http\TerminalMenus\Contracts\MenuSection;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The confirmation on this machine before files move: this folder, what the move replaces, and keeping the files first.
 */
abstract class TransferConfirmMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return $this->text('title');
    }

    /**
     * The folder, then the confirmation with keeping the files first, and the keys.
     *
     * @return list<MenuSection>
     */
    #[Override]
    protected function sections(): array
    {
        $keep = $this->item('keep')->onSelect(new Cancel());
        $move = $this->item('move')->onSelect(new GoOn());

        return [
            Menu::text(['{state.folder}']),
            Menu::confirm($this->title(), $this->text('consequence'), $keep, $move),
            Menu::keys([new Choose(), new Next(), new Cancel()]),
        ];
    }
}
