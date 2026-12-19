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
 * The cluster the journal is installed in and the namespace it gets there, before anything in it changes.
 */
#[Pregenerated('installer/menus/install-cluster.json')]
final class InstallClusterMenu extends ChoiceListMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install-cluster';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.install_cluster_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function lead(): MenuSection
    {
        return Menu::lead(['{state.cluster_line}', '{state.namespace_line}']);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function listName(): string
    {
        return 'cluster';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function choices(): array
    {
        return [$this->item('continue')->onSelect(new GoOn()), $this->item('back')->onSelect(new GoBack())];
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
