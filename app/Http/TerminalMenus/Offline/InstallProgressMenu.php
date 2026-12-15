<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Data\MenuKeyData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The installer installing: its four steps, each with how far it is, filled in by the installer as it runs them.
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
        $steps = [
            self::stepOf('preparing', __('core.terminal_menus.offline.install_progress_menu.preparing')),
            self::stepOf('downloading', __('core.terminal_menus.offline.install_progress_menu.downloading')),
            self::stepOf('installing', __('core.terminal_menus.offline.install_progress_menu.installing')),
            self::stepOf('database', __('core.terminal_menus.offline.install_progress_menu.database')),
        ];

        return [
            Menu::header($this->title(), '{state.folder}'),
            Menu::report('steps', $steps),
            Menu::spinner('current', '{state.current_step}'),
            Menu::keys([
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_progress_menu.escape'),
                    'label' => __('core.terminal_menus.offline.install_progress_menu.quit'),
                ]),
            ]),
        ];
    }

    /**
     * A step's row: its name, and how far it is, filled in under step_<name>.
     */
    private static function stepOf(string $name, string $label): ListPageItemData
    {
        return ListPageItemData::of($name, $label, Icon::Terminal, '')->withLine("{state.step_{$name}}");
    }
}
