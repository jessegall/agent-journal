<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Contracts\MenuSection;
use App\Http\TerminalMenus\Menu;
use Override;

/**
 * The installer finding no Docker: install it for the user, or show how to install it.
 */
#[Pregenerated('installer/menus/install-docker.json')]
final class InstallDockerMenu extends ChoiceListMenu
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
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.install_docker_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function lead(): MenuSection
    {
        return Menu::lead([$this->text('needed'), $this->text('asked')]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function listName(): string
    {
        return 'docker';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function choices(): array
    {
        return [
            $this->item('install')->onSelect(MenuAction::installDocker()),
            $this->item('guide')->onSelect(MenuAction::showDockerGuide()),
        ];
    }
}
