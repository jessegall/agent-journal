<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Actions\Move;
use App\Http\TerminalMenus\Data\MenuNoticeData;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * A choice of the installer about the folder chosen: what stands there, and the choices with the safe one first.
 */
abstract class InstallChoiceMenu extends TerminalMenu
{
    /**
     * What the choice is about, a line each.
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
        $choices = $this->choices();

        $keys = count($choices) > 1 ? [
            new Move(),
            new Choose(),
            new GoBack(),
        ] : [
            new Choose(),
            new GoBack(),
        ];

        return [
            Menu::header($this->title(), __('core.terminal_menus.offline.install_choice_menu.line')),
            Menu::lead($this->lines()),
            ...$this->notices(),
            Menu::list('choices', $choices),
            Menu::keys($keys),
        ];
    }

    /**
     * The notices under the lines; none unless the screen has its own.
     *
     * @return list<MenuNoticeData>
     */
    protected function notices(): array
    {
        return [];
    }
}
