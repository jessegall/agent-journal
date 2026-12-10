<?php

declare(strict_types=1);

namespace App\Agents\Exceptions;

use App\Support\Exceptions\Concerns\ThrowsLater;
use RuntimeException;

/**
 * @deprecated
 */
final class ReplyTagMissing extends RuntimeException
{
    /**
     * @use ThrowsLater<ReplyTagMissing>
     */
    use ThrowsLater;

    public static function in(string $words): self
    {
        return new self('These closing words open with no ![reply:inbox=INBOX_ID,message=NUMBER] command: '
            .mb_substr($words, 0, 80));
    }
}
