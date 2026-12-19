<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The conversations running in a folder, to choose the one whose settings show; the launcher fills in the project and
 * a row for each conversation.
 */
#[Pregenerated('domain/Terminals/resources/terminal/offline/running-conversations.json')]
final class RunningConversationsMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'running-conversations';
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
        return 'terminals.menus.running_conversations';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), '{state.project}'),
            Menu::repeatedList('running', 'running', $this->conversationItem()),
            Menu::note([$this->text('hint')]),
            Menu::choiceKeys(),
        ];
    }

    /**
     * The row of one running conversation: its program, and when it started at its right edge.
     */
    private function conversationItem(): TerminalMenuItemData
    {
        $started = __('terminals.menus.running_conversations.started', ['time' => '{row.started}']);

        return TerminalMenuItemData::of('{row.key}', '{row.program}')->withDetail($started);
    }
}
