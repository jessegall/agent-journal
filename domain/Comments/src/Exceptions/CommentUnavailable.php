<?php

declare(strict_types=1);

namespace Domain\Comments\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Support\Exceptions\Concerns\ThrowsLater;
use RuntimeException;

/**
 * A comment that is not on the record named, or that the caller may not read; both read the same.
 *
 * @deprecated
 */
final class CommentUnavailable extends RuntimeException implements CommandRefusal
{
    /**
     * @use ThrowsLater<CommentUnavailable>
     */
    use ThrowsLater;

    public static function for(string $commentId): self
    {
        return new self("Comment {$commentId} is not available.");
    }

    public static function selectionOnWholeRecord(string $commentId): self
    {
        return new self("Comment {$commentId} is about the whole record, so it has no text to select.");
    }
}
