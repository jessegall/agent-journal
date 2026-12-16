<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\Close;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Actions\OpenInBrowser;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Keys\EscapeKey;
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
            Menu::keys([new OpenInBrowser('setup_address'), new Close(), new Close()->on(new EscapeKey())]),
        ];
    }

    /**
     * The keys of every screen, with each that quits closing this one instead: the install is done, so leaving it ends
     * the installer as finished.
     */
    #[Override]
    protected function bindings(): array
    {
        return array_map(self::closingOf(...), parent::bindings());
    }

    /**
     * The binding, or Close on its key when it quits.
     */
    private static function closingOf(MenuAction $binding): MenuAction
    {
        if ($binding->name() === 'quit') {
            return new Close()->on($binding->key());
        }

        return $binding;
    }
}
