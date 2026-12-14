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
 * How to get Docker running by hand on this machine, filled in by the installer for its system.
 */
#[Pregenerated('installer/menus/install-guide.json')]
final class InstallGuideMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install-guide';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('core.terminal_menus.offline.install_guide_menu.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header('{state.guide_title}', __('core.terminal_menus.offline.install_guide_menu.line')),
            Menu::text([
                '{state.guide_text}',
                '{state.guide_address}',
                __('core.terminal_menus.offline.install_guide_menu.then'),
            ]),
            Menu::list('guide', [
                ListPageItemData::of('go_on', __('core.terminal_menus.offline.install_guide_menu.go_on'), Icon::Terminal, ''),
                ListPageItemData::of('close', __('core.terminal_menus.offline.install_guide_menu.close'), Icon::Terminal, ''),
            ]),
            Menu::keys([
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_guide_menu.move_keys'),
                    'label' => __('core.terminal_menus.offline.install_guide_menu.move'),
                ]),
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_guide_menu.enter'),
                    'label' => __('core.terminal_menus.offline.install_guide_menu.choose'),
                ]),
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_guide_menu.escape'),
                    'label' => __('core.terminal_menus.offline.install_guide_menu.quit_key'),
                ]),
            ]),
        ];
    }
}
