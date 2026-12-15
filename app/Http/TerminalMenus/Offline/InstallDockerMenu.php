<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\InstallDocker;
use App\Http\TerminalMenus\Actions\Move;
use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Actions\ShowDockerGuide;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The installer finding no Docker: install it for the user, or show how to install it.
 */
#[Pregenerated('installer/menus/install-docker.json')]
final class InstallDockerMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install-docker';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('core.terminal_menus.offline.install_docker_menu.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.install_docker_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            $this->header(),
            Menu::lead([$this->text('needed'), $this->text('asked')]),
            Menu::list('docker', [
                $this->item('install')->onSelect(new InstallDocker()),
                $this->item('guide')->onSelect(new ShowDockerGuide()),
            ]),
            Menu::keys([new Move(), new Choose(), new Quit()]),
        ];
    }
}
