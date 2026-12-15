<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Keys\LetterKey;
use App\Http\TerminalMenus\Keys\MenuKey;
use Override;

/**
 * Opens the settings.
 */
final readonly class OpenSettings extends MenuAction
{
    #[Override]
    public function name(): string
    {
        return 'open_settings';
    }

    #[Override]
    public function label(): string
    {
        return __('core.terminal_menus.actions.settings');
    }

    #[Override]
    public function key(): MenuKey
    {
        return new LetterKey('s');
    }
}
