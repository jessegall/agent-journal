<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus\Actions;

use App\Http\TerminalMenus\Actions\MenuAction;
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
        return __('terminals.menus.actions.continue_conversation');
    }

    #[Override]
    public function key(): MenuKey
    {
        return new LetterKey('c');
    }
}
