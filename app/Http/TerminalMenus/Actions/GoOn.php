<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Keys\EnterKey;
use App\Http\TerminalMenus\Keys\MenuKey;
use Override;

/**
 * Goes on to the next screen.
 */
final readonly class GoOn extends MenuAction
{
    #[Override]
    public function name(): string
    {
        return 'go_on';
    }

    #[Override]
    public function label(): string
    {
        return __('core.terminal_menus.actions.continue');
    }

    #[Override]
    public function key(): MenuKey
    {
        return new EnterKey();
    }
}
