<?php

declare(strict_types=1);

namespace App\Deprecated\States\Decisions\Exceptions;

use LogicException;

/**
 * @deprecated
 */
final class NoRefusalReason extends LogicException
{
    public static function forReply(string $replyType): self
    {
        return new self("Only a denial or a held stop carries a reason; this answer is {$replyType}.");
    }
}
