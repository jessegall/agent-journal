<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Keys\BackspaceKey;
use App\Http\TerminalMenus\Keys\MenuKey;
use Override;

/**
 * Deletes the last character of the field the cursor stands on.
 */
final readonly class DeleteCharacter extends MenuAction
{
    #[Override]
    public function name(): string
    {
        return 'delete_character';
    }

    #[Override]
    public function label(): string
    {
        return __('core.terminal_menus.actions.delete_character');
    }

    #[Override]
    public function key(): MenuKey
    {
        return new BackspaceKey();
    }
}
