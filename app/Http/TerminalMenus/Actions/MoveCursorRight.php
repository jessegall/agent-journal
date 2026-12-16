<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Keys\MenuKey;
use App\Http\TerminalMenus\Keys\RightKey;
use Override;

/**
 * Moves the cursor of the field it stands on one character to the right.
 */
final readonly class MoveCursorRight extends MenuAction
{
    #[Override]
    public function name(): string
    {
        return 'move_cursor_right';
    }

    #[Override]
    public function label(): string
    {
        return __('core.terminal_menus.actions.move_cursor_right');
    }

    #[Override]
    public function key(): MenuKey
    {
        return new RightKey();
    }
}
