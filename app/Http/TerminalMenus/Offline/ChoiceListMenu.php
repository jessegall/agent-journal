<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Actions\Move;
use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Contracts\MenuSection;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * A screen of the installer with its header, what it says under it, a list of choices, and the keys that move, choose
 * and leave.
 */
abstract class ChoiceListMenu extends TerminalMenu
{
    /**
     * What the screen says under its header.
     */
    abstract protected function lead(): MenuSection;

    /**
     * The name of the list of choices.
     */
    abstract protected function listName(): string;

    /**
     * The choices, top to bottom.
     *
     * @return list<TerminalMenuItemData>
     */
    abstract protected function choices(): array;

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
    protected function sections(): array
    {
        return [
            $this->header(),
            $this->lead(),
            Menu::list($this->listName(), $this->choices()),
            Menu::keys($this->keyLine()),
        ];
    }

    /**
     * What the keys of the key line do, left to right.
     *
     * @return list<MenuAction>
     */
    protected function keyLine(): array
    {
        return [
            new Move(),
            new Choose(),
            $this->leaveAction(),
        ];
    }

    /**
     * What the last key of the key line does: quit, unless the screen goes back.
     */
    protected function leaveAction(): MenuAction
    {
        return new Quit();
    }
}
