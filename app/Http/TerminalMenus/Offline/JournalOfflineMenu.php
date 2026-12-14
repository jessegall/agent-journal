<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Data\MenuKeyData;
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
    protected function title(): string
    {
        return __('core.terminal_menus.offline.journal_offline_menu.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), '{state.project}'),
            Menu::text([__('core.terminal_menus.offline.journal_offline_menu.unreached')]),
            Menu::list('offline', [
                ListPageItemData::of('retry', __('core.terminal_menus.offline.journal_offline_menu.retry'), Icon::Terminal, ''),
                ListPageItemData::of('quit', __('core.terminal_menus.offline.journal_offline_menu.quit'), Icon::Terminal, ''),
            ]),
            Menu::keys([
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.journal_offline_menu.enter'),
                    'label' => __('core.terminal_menus.offline.journal_offline_menu.try_again'),
                ]),
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.journal_offline_menu.escape'),
                    'label' => __('core.terminal_menus.offline.journal_offline_menu.quit_key'),
                ]),
            ]),
        ];
    }
}
