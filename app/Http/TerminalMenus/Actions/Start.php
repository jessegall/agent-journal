<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Keys\EnterKey;
use App\Http\TerminalMenus\Keys\MenuKey;
use Override;

/**
 * Starts what the screen offers.
 */
final readonly class Start extends MenuAction
{
    #[Override]
    public function name(): string
    {
        return 'start';
    }

    #[Override]
    public function label(): string
    {
        return __('core.terminal_menus.actions.start');
    }

    #[Override]
    public function key(): MenuKey
    {
        return new EnterKey();
    }
}
