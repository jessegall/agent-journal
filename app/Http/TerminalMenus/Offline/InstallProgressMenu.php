<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Data\MenuKeyData;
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
    protected function title(): string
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
            Menu::progress('steps', __('core.terminal_menus.offline.install_progress_menu.steps'), '{state.steps_done}', '{state.steps_total}'),
            Menu::work('current', '{state.current_step}', '{state.current_done}', '{state.current_total}', '{state.current_started}'),
            Menu::details('details', __('core.terminal_menus.offline.install_progress_menu.details_title'), '{state.details}'),
            Menu::keys([
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_progress_menu.details_key'),
                    'label' => '{state.details_label}',
                ]),
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_progress_menu.escape'),
                    'label' => __('core.terminal_menus.offline.install_progress_menu.quit'),
                ]),
            ]),
        ];
    }
}
