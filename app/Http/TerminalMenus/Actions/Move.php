<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Keys\MenuKey;
use App\Http\TerminalMenus\Keys\UpDownKey;
use Override;

/**
 * Moves the cursor between the rows.
 */
final readonly class Move extends MenuAction
{
    #[Override]
    public function name(): string
    {
        return 'move';
    }

    #[Override]
    public function label(): string
    {
        return __('core.terminal_menus.actions.move');
    }

    #[Override]
    public function key(): MenuKey
    {
        return new UpDownKey();
    }
}
