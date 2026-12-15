<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * A question of the installer about the folder chosen: what stands there, and the choices with the safe one first.
 */
abstract class InstallChoiceMenu extends TerminalMenu
{
    /**
     * What the question is about, a line each.
     *
     * @return list<string>
     */
    abstract protected function lines(): array;

    /**
     * The choices, the safe one first, as the cursor starts there: the safe one goes back, the other goes on.
     *
     * @return list<TerminalMenuItemData>
     */
    abstract protected function choices(): array;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), __('core.terminal_menus.offline.install_choice_menu.line')),
            Menu::text($this->lines()),
            Menu::list('choices', $this->choices()),
            Menu::keys([new Choose(), new GoBack()]),
        ];
    }
}
