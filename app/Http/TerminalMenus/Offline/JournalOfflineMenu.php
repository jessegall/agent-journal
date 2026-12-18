<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Actions\TryAgain;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Contracts\MenuSection;
use App\Http\TerminalMenus\Data\MenuHeaderData;
use App\Http\TerminalMenus\Enums\MenuRole;
use App\Http\TerminalMenus\Menu;
use Override;

/**
 * The journal command when the journal does not answer: try again or quit; the journal's and the project's names are filled in.
 */
#[Pregenerated('resources/terminal/offline/journal-offline.json')]
final class JournalOfflineMenu extends ChoiceListMenu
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
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.journal_offline_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function header(): MenuHeaderData
    {
        return Menu::header($this->title(), '{state.project}');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function lead(): MenuSection
    {
        $notice = PageNoticeData::withoutText(Icon::Terminal, $this->text('unreached'));

        return Menu::notice($notice, MenuRole::Danger);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function listName(): string
    {
        return 'offline';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function choices(): array
    {
        return [
            $this->item('retry')->onSelect(new TryAgain()),
            $this->item('quit')->onSelect(new Quit()),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function keyLine(): array
    {
        return [
            new TryAgain(),
            new Quit(),
        ];
    }
}
