<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Domain\Terminals\Dto\StartSettings;
use Override;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The first screen in a connected folder: the project, what a new chat starts with, and Start.
 */
final class StartMenu extends TerminalMenu
{
    /**
     * The path the journal command reads the start screen from, and reads it again from while it is open.
     */
    private const string ADDRESS = '/terminal/menus/v1/start';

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
    protected function refreshAddress(): Option
    {
        $query = http_build_query($this->settings->refreshValues);

        return new Some(self::ADDRESS.'?'.$query);
    }

    #[Override]
    protected function values(): array
    {
        return $this->settings->values;
    }

    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->settings->journalName, $this->settings->projectName),
            ...Menu::notices($this->settings->notices),
            Menu::list('settings', $this->settings->choiceItems),
            Menu::report('chat-folder', $this->settings->folderItems),
            Menu::button('start', __('terminals.menus.start.start')),
            Menu::keys($this->settings->keys),
        ];
    }
}
