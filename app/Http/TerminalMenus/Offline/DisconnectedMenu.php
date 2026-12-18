<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Actions\TryAgain;
use App\Http\TerminalMenus\Actions\WorkWithoutJournal;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Enums\MenuRole;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The journal command after the journal ended the chat's run, such as when its agent was deleted: reconnect, go on
 * without the journal, or quit.
 */
#[Pregenerated('resources/terminal/offline/disconnected.json')]
final class DisconnectedMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'disconnected';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('core.terminal_menus.offline.disconnected_menu.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.disconnected_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        $notice = PageNoticeData::withoutText(Icon::Terminal, __('core.terminal_menus.offline.disconnected_menu.ended'));

        return [
            Menu::header($this->title(), '{state.project}'),
            Menu::notice($notice, MenuRole::Danger),
            Menu::list('disconnected', [
                $this->item('reconnect')->onSelect(new TryAgain()),
                $this->item('without_journal')->onSelect(new WorkWithoutJournal()),
            ]),
            Menu::keys([new WorkWithoutJournal(), new Quit()]),
        ];
    }
}
