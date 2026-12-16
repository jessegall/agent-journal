<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\Cancel;
use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\GoOn;
use App\Http\TerminalMenus\Actions\Next;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Menu;
use Override;

/**
 * The installer's confirmation whether the journal in the folder chosen may be deleted for the new one.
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
    public function title(): string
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
            $this->item('keep')->onSelect(new Cancel()),
            $this->item('replace')->onSelect(new GoOn()),
        ];
    }

    /**
     * The folder, then the confirmation framed in Danger with Keep it focused first.
     */
    #[Override]
    protected function sections(): array
    {
        $choices = $this->choices();

        return [
            Menu::text(['{state.existing_folder}']),
            Menu::confirm($this->title(), __('core.terminal_menus.offline.replace_install_menu.deleted'), $choices[0], $choices[1]),
            Menu::keys([new Choose(), new Next(), new Cancel()]),
        ];
    }
}
