<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Keys\EnterKey;
use App\Http\TerminalMenus\Keys\MenuKey;
use Override;

/**
 * Runs the step that stopped once more.
 */
final readonly class TryAgain extends MenuAction
{
    #[Override]
    public function name(): string
    {
        return 'try_again';
    }

    #[Override]
    public function label(): string
    {
        return __('core.terminal_menus.actions.try_again');
    }

    #[Override]
    public function key(): MenuKey
    {
        return new EnterKey();
    }
}
