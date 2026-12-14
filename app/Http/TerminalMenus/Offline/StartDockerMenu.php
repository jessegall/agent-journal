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
 * The installer finding Docker installed but not running: start it for the user, or not now.
 */
#[Pregenerated('installer/menus/start-docker.json')]
final class StartDockerMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'start-docker';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('core.terminal_menus.offline.start_docker_menu.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), __('core.terminal_menus.offline.start_docker_menu.line')),
            Menu::text(['{state.start_text}']),
            Menu::list('start', [
                ListPageItemData::of('start', __('core.terminal_menus.offline.start_docker_menu.start'), Icon::Terminal, ''),
                ListPageItemData::of('close', __('core.terminal_menus.offline.start_docker_menu.close'), Icon::Terminal, ''),
            ]),
            Menu::keys([
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.start_docker_menu.move_keys'),
                    'label' => __('core.terminal_menus.offline.start_docker_menu.move'),
                ]),
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.start_docker_menu.enter'),
                    'label' => __('core.terminal_menus.offline.start_docker_menu.choose'),
                ]),
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.start_docker_menu.escape'),
                    'label' => __('core.terminal_menus.offline.start_docker_menu.quit_key'),
                ]),
            ]),
        ];
    }
}
