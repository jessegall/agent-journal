<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Keys\LetterKey;
use App\Http\TerminalMenus\Keys\MenuKey;
use Override;

/**
 * Opens the address the screen shows in the browser.
 */
final readonly class OpenInBrowser extends MenuAction
{
    #[Override]
    public function name(): string
    {
        return 'open_in_browser';
    }

    #[Override]
    public function verb(): string
    {
        return __('core.terminal_menus.actions.open_in_browser');
    }

    #[Override]
    public function key(): MenuKey
    {
        return new LetterKey('o');
    }
}
