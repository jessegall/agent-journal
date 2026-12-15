<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\TerminalMenus\Actions\OpenLog;
use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Actions\TryAgain;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Enums\MenuRole;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * An install step that stopped: what failed in plain words, filled in by the installer, with Try again and its details.
 */
#[Pregenerated('installer/menus/install-failure.json')]
final class InstallFailureMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install-failure';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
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
            Menu::notice(PageNoticeData::of(Icon::Terminal, '{state.failed_text}', '{state.failed_hint}'), MenuRole::Danger),
            Menu::notice(PageNoticeData::of(Icon::Terminal, __('core.terminal_menus.offline.install_failure_menu.kept'), ''), MenuRole::Good),
            Menu::list('failure', [
                $this->item('retry')->onSelect(new TryAgain()),
            ]),
            Menu::keys([new TryAgain(), new OpenLog(), new Quit()]),
        ];
    }
}
