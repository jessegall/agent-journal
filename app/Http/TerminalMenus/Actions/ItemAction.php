<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Keys\EnterKey;
use App\Http\TerminalMenus\Keys\MenuKey;
use Override;

/**
 * What choosing an item or a button does: chosen with Enter, and named Choose in the key line.
 */
abstract readonly class ItemAction extends MenuAction
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function label(): string
    {
        return __('core.terminal_menus.actions.choose');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): MenuKey
    {
        return new EnterKey();
    }
}
