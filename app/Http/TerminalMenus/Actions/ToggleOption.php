<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Keys\MenuKey;
use App\Http\TerminalMenus\Keys\SpaceKey;
use Override;

/**
 * Chooses the option the cursor stands on, or lets it go in a choice of several.
 */
final readonly class ToggleOption extends MenuAction
{
    #[Override]
    public function name(): string
    {
        return 'toggle_option';
    }

    #[Override]
    public function label(): string
    {
        return __('core.terminal_menus.actions.toggle_option');
    }

    #[Override]
    public function key(): MenuKey
    {
        return new SpaceKey();
    }
}
