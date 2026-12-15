<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus\Actions;

use App\Http\TerminalMenus\Actions\ItemAction;
use Override;

/**
 * Goes on with an earlier conversation of the folder in this terminal.
 */
final readonly class ContinueChat extends ItemAction
{
    /**
     * @param  string  $chat  The conversation's id.
     */
    public function __construct(private string $chat) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return 'continue_chat';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function values(): array
    {
        return [
            'chat' => $this->chat,
        ];
    }
}
