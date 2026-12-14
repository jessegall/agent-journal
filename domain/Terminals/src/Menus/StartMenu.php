<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Domain\Terminals\Dtos\StartSettings;
use Override;

/**
 * The first screen in a connected folder: the project, what a new chat starts with, and Start.
 */
final class StartMenu extends TerminalMenu
{
    public function __construct(public readonly StartSettings $settings) {}

    #[Override]
    public static function key(): string
    {
        return 'start';
    }

    #[Override]
    protected function title(): string
    {
        return $this->settings->journalName;
    }

    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->settings->journalName, $this->settings->projectName),
            Menu::list('settings', $this->settings->choiceItems),
            Menu::button('start', __('terminals.menus.start.start')),
            Menu::keys($this->settings->keys),
        ];
    }
}
