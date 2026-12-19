<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Contracts\MenuSection;
use App\Http\TerminalMenus\Menu;
use Override;

/**
 * The installer finding Docker installed but not running: start it for the user, or not now.
 */
#[Pregenerated('installer/menus/start-docker.json')]
final class StartDockerMenu extends ChoiceListMenu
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
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.start_docker_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function lead(): MenuSection
    {
        return Menu::text(['{state.start_text}']);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function listName(): string
    {
        return 'start';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function choices(): array
    {
        return [
            $this->item('start')->onSelect(MenuAction::start()),
            $this->item('close')->onSelect(MenuAction::close()),
        ];
    }
}
