<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Exceptions;

use LogicException;

/**
 * @deprecated
 */
final class InvalidObservationReply extends LogicException
{
    public static function forReply(string $replyType): self
    {
        return new self("The answer {$replyType} has no reply to a hook that only reports or a prompt.");
    }
}
