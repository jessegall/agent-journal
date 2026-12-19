<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus\Actions;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Keys\LetterKey;
use App\Http\TerminalMenus\Keys\MenuKey;
use Override;

/**
 * Starts the program again in the project on its own, without the journal.
 */
final readonly class WorkWithoutJournal extends MenuAction
{
    #[Override]
    public function name(): string
    {
        return 'work_without_journal';
    }

    #[Override]
    public function label(): string
    {
        return __('terminals.menus.actions.work_without_journal');
    }

    #[Override]
    public function key(): MenuKey
    {
        return new LetterKey('w');
    }
}
