<?php

declare(strict_types=1);

namespace Domain\Comments\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to a comment is refused.
 */
final class CommentRefused extends DomainRefusal
{
    /**
     * Refuses a text that is empty or too long.
     */
    public static function invalidText(string $value): self
    {
        return new self('comment.invalid_text', "A comment's text holds 1 to 4000 characters, not \"{$value}\".", 'text');
    }
}
