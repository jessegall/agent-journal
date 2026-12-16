<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\SetValue;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * Confirms whether a journal on this machine may read the home folder, so its folder picker lists the folders there; it
 * starts on keeping them private.
 */
#[Pregenerated('installer/menus/install-sharing.json')]
final class InstallSharingMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install-sharing';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return $this->text('title');
    }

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
    protected function sections(): array
    {
        $private = $this->item('private')->withLine($this->text('private_line'));
        $shared = $this->item('shared')->withLine($this->text('shared_line'));

        return [
            $this->header(),
            Menu::list('sharing', [
                $private->onSelect(new SetValue('bridge', 'off')),
                $shared->onSelect(new SetValue('bridge', 'on')),
            ]),
            Menu::choiceKeys(),
        ];
    }
}
