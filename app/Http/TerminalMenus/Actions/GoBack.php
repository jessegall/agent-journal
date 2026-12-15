<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Keys\EscapeKey;
use App\Http\TerminalMenus\Keys\MenuKey;
use Override;

/**
 * Goes back to the screen before.
 */
final readonly class GoBack extends MenuAction
{
    #[Override]
    public function name(): string
    {
        return 'go_back';
    }

    #[Override]
    public function label(): string
    {
        return __('core.terminal_menus.actions.back');
    }

    #[Override]
    public function key(): MenuKey
    {
        return new EscapeKey();
    }
}
