<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\Close;
use App\Http\TerminalMenus\Actions\OpenInBrowser;
use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The installer's last screen: where the journal answers and where it was installed, with O to open its setup page.
 */
#[Pregenerated('installer/menus/install-ready.json')]
final class InstallReadyMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install-ready';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('core.terminal_menus.offline.install_ready_menu.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::doneHeader($this->title(), __('core.terminal_menus.offline.install_ready_menu.line')),
            Menu::text([__('core.terminal_menus.offline.install_ready_menu.open_it')]),
            Menu::strong('{state.setup_address}'),
            Menu::note(['{state.reach}', '{state.installed_in}', '{state.browser_note}']),
            Menu::keys([new OpenInBrowser('setup_address'), new Close(), new Quit()]),
        ];
    }
}
