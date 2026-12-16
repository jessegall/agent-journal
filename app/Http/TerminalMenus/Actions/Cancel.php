<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Keys\EscapeKey;
use App\Http\TerminalMenus\Keys\MenuKey;
use Override;

/**
 * Leaves a confirmation before a deletion with nothing deleted, as going back does.
 */
final readonly class Cancel extends MenuAction
{
    #[Override]
    public function name(): string
    {
        return 'cancel';
    }

    #[Override]
    public function label(): string
    {
        return __('core.terminal_menus.actions.cancel');
    }

    #[Override]
    public function key(): MenuKey
    {
        return new EscapeKey();
    }
}
