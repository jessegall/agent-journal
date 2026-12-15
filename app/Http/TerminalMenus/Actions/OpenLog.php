<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Keys\LetterKey;
use App\Http\TerminalMenus\Keys\MenuKey;
use Override;

/**
 * Shows the last lines the work printed.
 */
final readonly class OpenLog extends MenuAction
{
    #[Override]
    public function name(): string
    {
        return 'show_details';
    }

    #[Override]
    public function label(): string
    {
        return __('core.terminal_menus.actions.show_details');
    }

    #[Override]
    public function key(): MenuKey
    {
        return new LetterKey('d');
    }
}
