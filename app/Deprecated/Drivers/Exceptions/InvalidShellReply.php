<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Exceptions;

use LogicException;

/**
 * @deprecated
 */
final class InvalidShellReply extends LogicException
{
    public static function forReply(string $replyType): self
    {
        return new self("The answer {$replyType} has no reply to a shell command.");
    }
}
