<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Engine\Attributes\KeyedByName;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use App\Http\TerminalMenus\Data\MenuListData;
use App\Http\TerminalMenus\Menu;
use Override;

/**
 * Confirms whether a journal on this machine may read the home folder, so its folder picker lists the folders there; it
 * starts on keeping them private.
 */
#[TerminalKey('install-sharing')]
#[Pregenerated('installer/menus/install-sharing.json')]
final class InstallSharingMenu extends ValueChoiceMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.install_sharing_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function field(): string
    {
        return 'bridge';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    #[KeyedByName('the key of the choice')]
    protected function choiceValues(): array
    {
        return [
            'private' => 'off',
            'shared' => 'on',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function listOf(array $choices): MenuListData
    {
        return Menu::list('sharing', $choices);
    }
}
