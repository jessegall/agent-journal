<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Data\MenuKeyData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The installer waiting for a Docker step, such as its download or its start, which it marks finished when Docker answers.
 */
#[Pregenerated('installer/menus/wait-for-docker.json')]
final class WaitForDockerMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'wait-for-docker';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('core.terminal_menus.offline.wait_for_docker_menu.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header('{state.wait_title}', __('core.terminal_menus.offline.wait_for_docker_menu.line')),
            Menu::text(['{state.wait_text}']),
            Menu::spinner('docker', '{state.wait_doing}'),
            Menu::keys([
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.wait_for_docker_menu.escape'),
                    'label' => __('core.terminal_menus.offline.wait_for_docker_menu.quit'),
                ]),
            ]),
        ];
    }
}
