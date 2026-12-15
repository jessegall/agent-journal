<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Keys\EnterKey;
use App\Http\TerminalMenus\Keys\MenuKey;
use Override;

/**
 * Chooses the row the cursor is on.
 */
final readonly class Choose extends MenuAction
{
    #[Override]
    public function name(): string
    {
        return 'choose';
    }

    #[Override]
    public function label(): string
    {
        return __('core.terminal_menus.actions.choose');
    }

    #[Override]
    public function key(): MenuKey
    {
        return new EnterKey();
    }
}
