<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Keys\ControlKey;
use App\Http\TerminalMenus\Keys\MenuKey;
use Override;

/**
 * Empties the field the cursor stands on.
 */
final readonly class ClearField extends MenuAction
{
    #[Override]
    public function name(): string
    {
        return 'clear_field';
    }

    #[Override]
    public function label(): string
    {
        return __('core.terminal_menus.actions.clear_field');
    }

    #[Override]
    public function key(): MenuKey
    {
        return new ControlKey('u');
    }
}
