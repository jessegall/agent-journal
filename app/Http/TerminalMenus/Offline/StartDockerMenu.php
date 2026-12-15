<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\Close;
use App\Http\TerminalMenus\Actions\Move;
use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Actions\Start;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The installer finding Docker installed but not running: start it for the user, or not now.
 */
#[Pregenerated('installer/menus/start-docker.json')]
final class StartDockerMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'start-docker';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('core.terminal_menus.offline.start_docker_menu.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.start_docker_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), __('core.terminal_menus.offline.start_docker_menu.line')),
            Menu::text(['{state.start_text}']),
            Menu::list('start', [
                $this->item('start')->onSelect(new Start()),
                $this->item('close')->onSelect(new Close()),
            ]),
            Menu::keys([new Move(), new Choose(), new Quit()]),
        ];
    }
}
