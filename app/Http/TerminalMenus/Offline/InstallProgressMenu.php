<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Actions\ToggleLog;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The installer installing: how many of its steps are done, and the step in hand with how far it is, filled in by the
 * installer as it runs them.
 */
#[Pregenerated('installer/menus/install-progress.json')]
final class InstallProgressMenu extends TerminalMenu
{
    /**
     * The lines the details always take while they are open, so the screen keeps its height.
     */
    private const int DETAILS_HEIGHT = 10;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install-progress';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('core.terminal_menus.offline.install_progress_menu.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), __('core.terminal_menus.offline.install_progress_menu.line')),
            Menu::steps('steps', [
                Menu::step(__('core.terminal_texts.install.step_preparing'), '{state.step_preparing}'),
                Menu::step(__('core.terminal_texts.install.step_downloading'), '{state.step_downloading}'),
                Menu::step(__('core.terminal_texts.install.step_installing'), '{state.step_installing}'),
                Menu::step(__('core.terminal_texts.install.step_database'), '{state.step_database}'),
            ]),
            Menu::space(),
            Menu::work('current', '{state.current_step}', '{state.current_done}', '{state.current_total}', '{state.current_started}'),
            Menu::space(),
            Menu::details('details', __('core.terminal_menus.offline.install_progress_menu.details_title'), '{state.details}', self::DETAILS_HEIGHT),
            Menu::keys([new ToggleLog(), new Quit()]),
        ];
    }
}
