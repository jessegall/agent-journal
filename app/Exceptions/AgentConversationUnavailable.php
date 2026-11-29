<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use RuntimeException;

/**
 * A new conversation that cannot open, as this journal runs no conversation domain.
 */
final class AgentConversationUnavailable extends RuntimeException implements CommandRefusal
{
    public static function withoutConversation(): self
    {
        return new self('A new conversation needs the conversation domain, which this journal does not run. Nothing was made.');
    }
}
