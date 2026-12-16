<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Data\MenuListData;
use App\Http\TerminalMenus\Menu;
use Override;

/**
 * How users reach a journal installed on a server: at the server's own address, through a proxy of the owner's in
 * front of it, or at a domain the journal serves itself on the usual web ports.
 */
#[Pregenerated('installer/menus/install-reach.json')]
final class InstallReachMenu extends ValueChoiceMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install-reach';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.install_reach_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function field(): string
    {
        return 'reach';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function choiceValues(): array
    {
        return [
            'address' => 'address',
            'proxy' => 'proxy',
            'served' => 'served',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function listOf(array $choices): MenuListData
    {
        return Menu::listWithLinesBelow('reach', $choices);
    }
}
