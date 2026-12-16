<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Keys\LeftKey;
use App\Http\TerminalMenus\Keys\MenuKey;
use Override;

/**
 * Moves the cursor of the field it stands on one character to the left.
 */
final readonly class MoveCursorLeft extends MenuAction
{
    #[Override]
    public function name(): string
    {
        return 'move_cursor_left';
    }

    #[Override]
    public function label(): string
    {
        return __('core.terminal_menus.actions.move_cursor_left');
    }

    #[Override]
    public function key(): MenuKey
    {
        return new LeftKey();
    }
}
