<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Keys\MenuKey;
use App\Http\TerminalMenus\Keys\UpKey;
use Override;

/**
 * Moves the cursor to the row or field above.
 */
final readonly class Previous extends MenuAction
{
    #[Override]
    public function name(): string
    {
        return 'previous';
    }

    #[Override]
    public function label(): string
    {
        return __('core.terminal_menus.actions.previous');
    }

    #[Override]
    public function key(): MenuKey
    {
        return new UpKey();
    }
}
