<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Actions\GoOn;
use App\Http\TerminalMenus\Actions\Move;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The installer asking before a step that needs the user's password, with Back first.
 */
#[Pregenerated('installer/menus/install-permission.json')]
final class InstallPermissionMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install-permission';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('core.terminal_menus.offline.install_permission_menu.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.install_permission_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), __('core.terminal_menus.offline.install_permission_menu.line')),
            Menu::text(['{state.permission_step}', __('core.terminal_menus.offline.install_permission_menu.password')]),
            Menu::list('permission', [
                $this->item('back')->onSelect(new GoBack()),
                $this->item('continue')->onSelect(new GoOn()),
            ]),
            Menu::keys([new Move(), new Choose(), new GoBack()]),
        ];
    }
}
