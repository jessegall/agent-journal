<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Enums\MenuRole;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * Work a terminal requested did not happen: its title, the reason in Danger, and the way back.
 */
#[Pregenerated('resources/terminal/offline/failure.json')]
final class FailureMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'failure';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return '{state.title}';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        $refusal = PageNoticeData::withoutText(Icon::Terminal, '{state.message}');

        return [
            Menu::header($this->title(), '{state.project}'),
            Menu::notice($refusal, MenuRole::Danger),
            Menu::keys([MenuAction::goBack()]),
        ];
    }
}
