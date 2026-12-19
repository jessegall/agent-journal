<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Actions\ToggleLog;
use App\Http\TerminalMenus\Data\MenuStepData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The installer working: the steps of this install with how each stands, and the step in hand with how far it is, filled
 * in by the installer as it runs them.
 */
abstract class InstallStepsMenu extends TerminalMenu
{
    /**
     * The lines the details always take while they are open, so the screen keeps its height.
     */
    private const int DETAILS_HEIGHT = 10;

    /**
     * The steps, in the order they run.
     *
     * @return list<MenuStepData>
     */
    abstract protected function steps(): array;

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function title(): string
    {
        return __('core.terminal_menus.offline.install_progress_menu.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function sections(): array
    {
        return [
            Menu::header($this->title(), __('core.terminal_menus.offline.install_progress_menu.line')),
            Menu::steps('steps', $this->steps()),
            Menu::space(),
            Menu::work(
                'current',
                '{state.current_step}',
                '{state.current_done}',
                '{state.current_total}',
                '{state.current_started}',
            ),
            Menu::space(),
            Menu::details(
                'details',
                __('core.terminal_menus.offline.install_progress_menu.details_title'),
                '{state.details}',
                self::DETAILS_HEIGHT,
            ),
            Menu::keys([new ToggleLog(), new Quit()]),
        ];
    }
}
