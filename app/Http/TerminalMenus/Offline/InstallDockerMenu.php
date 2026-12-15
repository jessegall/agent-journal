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
 * The installer finding no Docker: install it for the user, or show how to install it.
 */
#[Pregenerated('installer/menus/install-docker.json')]
final class InstallDockerMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install-docker';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('core.terminal_menus.offline.install_docker_menu.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), __('core.terminal_menus.offline.install_docker_menu.line')),
            Menu::lead([
                __('core.terminal_menus.offline.install_docker_menu.needed'),
                __('core.terminal_menus.offline.install_docker_menu.asked'),
            ]),
            Menu::list('docker', [
                ListPageItemData::of('install', __('core.terminal_menus.offline.install_docker_menu.install'), Icon::Terminal, ''),
                ListPageItemData::of('guide', __('core.terminal_menus.offline.install_docker_menu.guide'), Icon::Terminal, ''),
            ]),
            Menu::keys([
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_docker_menu.move_keys'),
                    'label' => __('core.terminal_menus.offline.install_docker_menu.move'),
                ]),
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_docker_menu.enter'),
                    'label' => __('core.terminal_menus.offline.install_docker_menu.choose'),
                ]),
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_docker_menu.escape'),
                    'label' => __('core.terminal_menus.offline.install_docker_menu.back'),
                ]),
            ]),
        ];
    }
}
