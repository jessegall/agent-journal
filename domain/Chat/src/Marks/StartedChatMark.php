<?php

declare(strict_types=1);

namespace Domain\Chat\Marks;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use Domain\Chat\Contracts\ToolMark;
use Domain\Chat\Jobs\MarkStartedChat;
use Domain\Chat\Mcp\Tools\StartChatTool;
use Override;

/**
 * The mark of a chat the agent started for its user, which opens that chat.
 */
final class StartedChatMark extends ToolMark
{
    /**
     * The key of the mark.
     */
    public const string KEY = 'chat.started_chat';

    #[Override]
    public function key(): string
    {
        return self::KEY;
    }

    #[Override]
    public function line(): string
    {
        return __('chat.mark.started_chat');
    }

    #[Override]
    public function icon(): Icon
    {
        return Icon::Speech;
    }

    #[Override]
    public function tools(): array
    {
        return [StartChatTool::class];
    }

    #[Override]
    public function isInline(): bool
    {
        return true;
    }

    #[Override]
    public function writer(): Option
    {
        return new Some(MarkStartedChat::class);
    }
}
