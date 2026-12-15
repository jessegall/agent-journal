<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Keys\LeftKey;
use App\Http\TerminalMenus\Keys\MenuKey;
use Override;

/**
 * Opens the tab before the open one, while the cursor stands on the tabs.
 */
final readonly class PreviousTab extends MenuAction
{
    #[Override]
    public function name(): string
    {
        return 'previous_tab';
    }

    #[Override]
    public function label(): string
    {
        return __('core.terminal_menus.actions.previous_tab');
    }

    #[Override]
    public function key(): MenuKey
    {
        return new LeftKey();
    }
}
