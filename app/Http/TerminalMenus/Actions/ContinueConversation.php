<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Keys\LetterKey;
use App\Http\TerminalMenus\Keys\MenuKey;
use Override;

/**
 * Goes on with an earlier conversation.
 */
final readonly class ContinueConversation extends MenuAction
{
    #[Override]
    public function name(): string
    {
        return 'continue_conversation';
    }

    #[Override]
    public function label(): string
    {
        return __('core.terminal_menus.actions.continue');
    }

    #[Override]
    public function key(): MenuKey
    {
        return new LetterKey('c');
    }
}
