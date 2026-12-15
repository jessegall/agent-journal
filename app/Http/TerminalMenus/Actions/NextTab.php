<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Keys\MenuKey;
use App\Http\TerminalMenus\Keys\RightKey;
use Override;

/**
 * Opens the tab after the open one, while the cursor stands on the tabs.
 */
final readonly class NextTab extends MenuAction
{
    #[Override]
    public function name(): string
    {
        return 'next_tab';
    }

    #[Override]
    public function label(): string
    {
        return __('core.terminal_menus.actions.next_tab');
    }

    #[Override]
    public function key(): MenuKey
    {
        return new RightKey();
    }
}
