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
 * The installer looking at this machine: each requirement with what was found, filled in by the installer as it looks.
 */
#[Pregenerated('installer/menus/install-requirements.json')]
final class InstallRequirementsMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install-requirements';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('core.terminal_menus.offline.install_requirements_menu.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        $requirements = [
            self::requirementOf('docker', __('core.terminal_menus.offline.install_requirements_menu.docker')),
            self::requirementOf('docker_running', __('core.terminal_menus.offline.install_requirements_menu.docker_running')),
            self::requirementOf('version', __('core.terminal_menus.offline.install_requirements_menu.version')),
            self::requirementOf('address', __('core.terminal_menus.offline.install_requirements_menu.address')),
            self::requirementOf('space', __('core.terminal_menus.offline.install_requirements_menu.space')),
            self::requirementOf('earlier', __('core.terminal_menus.offline.install_requirements_menu.earlier')),
        ];

        return [
            Menu::header($this->title(), __('core.terminal_menus.offline.install_requirements_menu.line')),
            Menu::report('requirements', $requirements),
            Menu::keys([
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_requirements_menu.enter'),
                    'label' => __('core.terminal_menus.offline.install_requirements_menu.continue'),
                ]),
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_requirements_menu.escape'),
                    'label' => __('core.terminal_menus.offline.install_requirements_menu.quit'),
                ]),
            ]),
        ];
    }

    /**
     * A requirement's row: its label, and what the installer found, filled in under found_<name>.
     */
    private static function requirementOf(string $name, string $label): ListPageItemData
    {
        return ListPageItemData::of($name, $label, Icon::Terminal, '')
            ->withLine("{state.found_{$name}}")
            ->withMark("{state.state_{$name}}", '');
    }
}
