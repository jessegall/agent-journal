<?php

declare(strict_types=1);

namespace Domain\Projects\Menus;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The journal command in a folder no journal is linked to: how to link it.
 */
#[Pregenerated('domain/Projects/resources/terminal/offline/folder-not-connected.json')]
final class FolderNotConnectedMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'folder-not-connected';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('projects.menus.folder_not_connected.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), '{state.folder}'),
            Menu::lead([
                __('projects.menus.folder_not_connected.open_project'),
                __('projects.menus.folder_not_connected.run_line'),
            ]),
            Menu::closeKeys(),
        ];
    }
}
