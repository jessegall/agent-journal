<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Actions\GoOn;
use App\Http\TerminalMenus\Actions\StartOver;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use Override;

/**
 * The folder chosen holds an install that did not finish: it goes on there with its settings and data, or another
 * folder is chosen.
 */
#[Pregenerated('installer/menus/install-unfinished.json')]
final class UnfinishedInstallMenu extends InstallChoiceMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install-unfinished';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return $this->text('title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function lines(): array
    {
        return [
            '{state.existing_folder}',
            $this->text('kept'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.unfinished_install_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function choices(): array
    {
        return [
            $this->item('resume')->onSelect(new GoOn()),
            $this->item('start_over')->onSelect(new StartOver()),
            $this->item('another')->onSelect(new GoBack()),
        ];
    }
}
