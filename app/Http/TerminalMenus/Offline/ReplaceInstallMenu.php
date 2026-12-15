<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Actions\GoOn;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use Override;

/**
 * The installer asks whether the journal in the folder chosen may be deleted for the new one.
 */
#[Pregenerated('installer/menus/install-replace.json')]
final class ReplaceInstallMenu extends InstallChoiceMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install-replace';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('core.terminal_menus.offline.replace_install_menu.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function lines(): array
    {
        return [
            '{state.existing_folder}',
            __('core.terminal_menus.offline.replace_install_menu.deleted'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.replace_install_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function choices(): array
    {
        return [
            $this->item('keep')->onSelect(new GoBack()),
            $this->item('replace')->onSelect(new GoOn()),
        ];
    }
}
