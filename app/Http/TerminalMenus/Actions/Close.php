<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Keys\EnterKey;
use App\Http\TerminalMenus\Keys\MenuKey;
use Override;

/**
 * Closes the screen.
 */
final readonly class Close extends MenuAction
{
    #[Override]
    public function name(): string
    {
        return 'close';
    }

    #[Override]
    public function label(): string
    {
        return __('core.terminal_menus.actions.close');
    }

    #[Override]
    public function key(): MenuKey
    {
        return new EnterKey();
    }
}
