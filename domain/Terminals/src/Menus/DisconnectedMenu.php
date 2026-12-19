<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Contracts\MenuSection;
use App\Http\TerminalMenus\Data\MenuHeaderData;
use App\Http\TerminalMenus\Enums\MenuRole;
use App\Http\TerminalMenus\Keys\MenuKey;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\Offline\ChoiceListMenu;
use Override;

/**
 * The journal command after the journal ended its run, such as when the agent was deleted: reconnect, go on without the
 * journal, or quit.
 */
#[Pregenerated('domain/Terminals/resources/terminal/offline/disconnected.json')]
final class DisconnectedMenu extends ChoiceListMenu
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
    protected function textPrefix(): string
    {
        return 'terminals.menus.disconnected';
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
        $notice = PageNoticeData::withoutText(Icon::Terminal, $this->text('ended'));

        return Menu::notice($notice, MenuRole::Danger);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function listName(): string
    {
        return 'disconnected';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function choices(): array
    {
        return [
            $this->item('reconnect')->onSelect(MenuAction::tryAgain()),
            $this->item('without_journal')->onSelect(self::workWithoutJournal()),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function keyLine(): array
    {
        return [self::workWithoutJournal(), MenuAction::quit()];
    }

    /**
     * Starts the program again in the project on its own, without the journal.
     */
    private static function workWithoutJournal(): MenuAction
    {
        return MenuAction::named(
            'work_without_journal',
            __('terminals.menus.actions.work_without_journal'),
            MenuKey::letter('w'),
        );
    }
}
