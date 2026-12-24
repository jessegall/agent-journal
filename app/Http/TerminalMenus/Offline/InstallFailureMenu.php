<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use App\Http\TerminalMenus\Enums\MenuRole;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * An install step that stopped: what failed in plain words, filled in by the installer, with Try again and its details.
 */
#[TerminalKey('install-failure')]
#[Pregenerated('installer/menus/install-failure.json')]
final class InstallFailureMenu extends TerminalMenu
{
    /**
     * The most lines of what the steps printed the details show.
     */
    private const int DETAILS_LINE_LIMIT = 10;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return '{state.failed_title}';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.install_failure_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), __('core.terminal_menus.offline.install_failure_menu.line')),
            Menu::notice(
                PageNoticeData::of(Icon::Terminal, '{state.failed_text}', '{state.failed_hint}'),
                MenuRole::Danger,
            ),
            Menu::notice(
                PageNoticeData::ofTerminal(__('core.terminal_menus.offline.install_failure_menu.kept')),
                MenuRole::Good,
            ),
            Menu::list('failure', [$this->item('retry')->onSelect(MenuAction::tryAgain())]),
            Menu::details(
                'details',
                __('core.terminal_menus.offline.install_progress_menu.details_title'),
                '{state.details}',
                self::DETAILS_LINE_LIMIT,
            ),
            Menu::keys([MenuAction::tryAgain(), MenuAction::toggleLog(), MenuAction::quit()]),
        ];
    }
}
