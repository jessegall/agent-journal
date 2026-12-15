<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Keys\EscapeKey;
use App\Http\TerminalMenus\Keys\MenuKey;
use Override;

/**
 * Leaves the screen and the script that shows it.
 */
final readonly class Quit extends MenuAction
{
    #[Override]
    public function name(): string
    {
        return 'quit';
    }

    #[Override]
    public function label(): string
    {
        return __('core.terminal_menus.actions.quit');
    }

    #[Override]
    public function key(): MenuKey
    {
        return new EscapeKey();
    }
}
