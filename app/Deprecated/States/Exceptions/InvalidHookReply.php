<?php

declare(strict_types=1);

namespace App\Deprecated\States\Exceptions;

use LogicException;

/**
 * @deprecated
 */
final class InvalidHookReply extends LogicException
{
    public static function for(string $method, string $replyType): self
    {
        return new self("The hook {$method} cannot take the answer {$replyType}.");
    }
}
