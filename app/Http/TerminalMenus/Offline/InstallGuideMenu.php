<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\Close;
use App\Http\TerminalMenus\Actions\GoOn;
use App\Http\TerminalMenus\Actions\Move;
use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * How to get Docker running by hand on this machine, filled in by the installer for its system.
 */
#[Pregenerated('installer/menus/install-guide.json')]
final class InstallGuideMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install-guide';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('core.terminal_menus.offline.install_guide_menu.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.install_guide_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header('{state.guide_title}', __('core.terminal_menus.offline.install_guide_menu.line')),
            Menu::text([
                '{state.guide_text}',
                '{state.guide_address}',
                __('core.terminal_menus.offline.install_guide_menu.then'),
            ]),
            Menu::list('guide', [
                $this->item('go_on')->onSelect(new GoOn()),
                $this->item('close')->onSelect(new Close()),
            ]),
            Menu::keys([new Move(), new Choose(), new Quit()]),
        ];
    }
}
