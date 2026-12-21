<?php

declare(strict_types=1);

namespace Domain\Chat\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A refusal to let an agent start a chat.
 */
final class ChatStartRefused extends DomainRefusal
{
    /**
     * The refusal for an agent that works in no chat with a user, such as a subagent.
     */
    public static function withoutUser(): self
    {
        return new self('chat_start.without_user', __('chat.chat_start_refused.without_user'));
    }
}
