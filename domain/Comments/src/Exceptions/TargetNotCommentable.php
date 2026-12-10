<?php

declare(strict_types=1);

namespace Domain\Comments\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use RuntimeException;

/**
 * A record that takes no comments.
 *
 * @deprecated
 */
final class TargetNotCommentable extends RuntimeException implements CommandRefusal
{
    public static function for(string $type): self
    {
        return new self("A {$type} takes no comments.");
    }
}
