<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Keys\MenuKey;
use App\Http\TerminalMenus\Keys\TabKey;
use Override;

/**
 * Moves the cursor to the row or field below.
 */
final readonly class Next extends MenuAction
{
    #[Override]
    public function name(): string
    {
        return 'next';
    }

    #[Override]
    public function label(): string
    {
        return __('core.terminal_menus.actions.next');
    }

    #[Override]
    public function key(): MenuKey
    {
        return new TabKey();
    }
}
