<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\Cancel;
use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\GoOn;
use App\Http\TerminalMenus\Actions\Next;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The question on this machine before files move: this folder, what the move replaces, and keeping the files first.
 */
abstract class TransferConfirmMenu extends TerminalMenu
{
    #[Override]
    protected function title(): string
    {
        return $this->text('title');
    }

    #[Override]
    protected function sections(): array
    {
        return [
            Menu::text([
                '{state.folder}',
            ]),
            Menu::confirm(
                $this->title(),
                $this->text('consequence'),
                $this->item('keep')->onSelect(new Cancel()),
                $this->item('move')->onSelect(new GoOn()),
            ),
            Menu::keys([new Choose(), new Next(), new Cancel()]),
        ];
    }
}
