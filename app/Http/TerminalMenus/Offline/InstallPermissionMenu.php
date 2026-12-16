<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Actions\GoOn;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Contracts\MenuSection;
use App\Http\TerminalMenus\Menu;
use Override;

/**
 * The installer asking before a step that needs the user's password, with Back first.
 */
#[Pregenerated('installer/menus/install-permission.json')]
final class InstallPermissionMenu extends ChoiceListMenu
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
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.install_permission_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function lead(): MenuSection
    {
        return Menu::lead(['{state.permission_step}', $this->text('password')]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function listName(): string
    {
        return 'permission';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function choices(): array
    {
        return [
            $this->item('back')->onSelect(new GoBack()),
            $this->item('continue')->onSelect(new GoOn()),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function leaveAction(): MenuAction
    {
        return new GoBack();
    }
}
