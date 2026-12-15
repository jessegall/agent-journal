<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Enums\Icon;
use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The conversations running in a folder, to choose the one whose settings show; the launcher fills in the project and
 * a row for each conversation.
 */
#[Pregenerated('resources/terminal/offline/running-chats.json')]
final class RunningChatsMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'running-chats';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return $this->text('title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.running_chats_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), '{state.project}'),
            Menu::repeatedList('running', 'running', $this->chatItem()),
            Menu::text([
                $this->text('hint'),
            ]),
            Menu::keys([new Choose(), new GoBack()]),
        ];
    }

    /**
     * The row of one running conversation: its program, and when it started.
     */
    private function chatItem(): TerminalMenuItemData
    {
        $started = __('core.terminal_menus.offline.running_chats_menu.started', ['time' => '{row.started}']);

        return TerminalMenuItemData::of('{row.key}', '{row.program}', Icon::Terminal, '')->withLine($started);
    }
}
