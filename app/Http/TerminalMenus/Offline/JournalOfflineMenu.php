<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageNoticeData;
use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Actions\TryAgain;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Enums\MenuRole;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The journal command when the journal does not answer: try again or quit; the journal's and the project's names are filled in.
 */
#[Pregenerated('resources/terminal/offline/journal-offline.json')]
final class JournalOfflineMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'journal-offline';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('core.terminal_menus.offline.journal_offline_menu.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.journal_offline_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), '{state.project}'),
            Menu::notice(PageNoticeData::withoutText(Icon::Terminal, __('core.terminal_menus.offline.journal_offline_menu.unreached')), MenuRole::Danger),
            Menu::list('offline', [
                $this->item('retry')->onSelect(new TryAgain()),
                ListPageItemData::withoutAddress('quit', __('core.terminal_menus.offline.journal_offline_menu.quit'), Icon::Terminal),
            ]),
            Menu::keys([new TryAgain(), new Quit()]),
        ];
    }
}
