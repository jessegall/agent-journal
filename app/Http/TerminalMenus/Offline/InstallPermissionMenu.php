<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use App\Http\TerminalMenus\Contracts\MenuSection;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Menu;
use Override;

/**
 * The installer's question before a step that takes administrator rights, with the way back first.
 */
#[TerminalKey('install-permission')]
#[Pregenerated('installer/menus/install-permission.json')]
final class InstallPermissionMenu extends ChoiceListMenu
{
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
    public function title(): string
    {
        return '{state.question}';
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
            TerminalMenuItemData::of('back', '{state.refuse}')->onSelect(MenuAction::goBack()),
            TerminalMenuItemData::of('continue', '{state.accept}')->onSelect(MenuAction::goOn()),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function leaveAction(): MenuAction
    {
        return MenuAction::goBack();
    }
}
