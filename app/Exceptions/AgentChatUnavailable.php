<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use RuntimeException;

/**
 * A new chat that cannot open, as this journal runs no Chat.
 */
final class AgentChatUnavailable extends RuntimeException implements CommandRefusal
{
    public static function withoutChat(): self
    {
        return new self('A new chat needs Chat, which this journal does not run. Nothing was made.');
    }
}
