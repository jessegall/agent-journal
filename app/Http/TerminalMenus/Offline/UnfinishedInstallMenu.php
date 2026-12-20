<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use Override;

/**
 * The folder chosen holds an install that did not finish: it goes on there with its settings and data, or another
 * folder is chosen.
 */
#[TerminalKey('install-unfinished')]
#[Pregenerated('installer/menus/install-unfinished.json')]
final class UnfinishedInstallMenu extends InstallChoiceMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function lines(): array
    {
        return ['{state.existing_folder}', $this->text('kept')];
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
            $this->item('resume')->onSelect(MenuAction::goOn()),
            $this->item('start_over')->onSelect(MenuAction::startOver()),
            $this->item('another')->onSelect(MenuAction::goBack()),
        ];
    }
}
