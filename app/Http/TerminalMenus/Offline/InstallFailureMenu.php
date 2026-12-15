<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageNoticeData;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Data\MenuKeyData;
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
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), __('core.terminal_menus.offline.install_failure_menu.line')),
            Menu::notice(PageNoticeData::of(Icon::Terminal, '{state.failed_text}', '{state.failed_hint}'), MenuRole::Danger),
            Menu::notice(PageNoticeData::of(Icon::Terminal, __('core.terminal_menus.offline.install_failure_menu.kept'), ''), MenuRole::Good),
            Menu::list('failure', [
                ListPageItemData::of('retry', __('core.terminal_menus.offline.install_failure_menu.retry'), Icon::Terminal, ''),
            ]),
            Menu::keys([
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_failure_menu.enter'),
                    'label' => __('core.terminal_menus.offline.install_failure_menu.try_again'),
                ]),
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_failure_menu.details_key'),
                    'label' => __('core.terminal_menus.offline.install_failure_menu.details'),
                ]),
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_failure_menu.escape'),
                    'label' => __('core.terminal_menus.offline.install_failure_menu.quit'),
                ]),
            ]),
        ];
    }
}
