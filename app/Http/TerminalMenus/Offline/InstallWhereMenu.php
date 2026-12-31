<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Engine\Attributes\KeyedByName;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use App\Http\TerminalMenus\Data\MenuListData;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Menu;
use Override;

/**
 * Lets the user choose where the journal runs: on this machine, reached at localhost, or on a server, reached at its
 * own address.
 */
#[TerminalKey('install-where')]
#[Pregenerated('installer/menus/install-where.json')]
final class InstallWhereMenu extends ValueChoiceMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.install_where_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function field(): string
    {
        return 'place';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    #[KeyedByName('the key of the choice')]
    protected function choiceValues(): array
    {
        return [
            'machine' => 'machine',
            'server' => 'server',
            'cluster' => 'cluster',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function listOf(array $choices): MenuListData
    {
        return Menu::listWithLinesBelow('where', $choices);
    }

    /**
     * The row of that key; the cluster's shows only on a machine whose kubectl reaches one.
     */
    #[Override]
    protected function choiceOf(string $key, string $value): TerminalMenuItemData
    {
        $choice = parent::choiceOf($key, $value);

        if ($key === 'cluster') {
            return $choice->shownWith('cluster');
        }

        return $choice;
    }
}
