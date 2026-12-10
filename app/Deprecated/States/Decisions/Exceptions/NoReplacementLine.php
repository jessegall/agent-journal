<?php

declare(strict_types=1);

namespace App\Deprecated\States\Decisions\Exceptions;

use LogicException;

/**
 * @deprecated
 */
final class NoReplacementLine extends LogicException
{
    public static function forReply(string $replyType): self
    {
        return new self("Only a rewrite carries a replacement line; this answer is {$replyType}.");
    }
}
