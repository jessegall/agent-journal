<?php

declare(strict_types=1);

namespace Domain\Comments\Exceptions;

use RuntimeException;

/**
 * Thrown when a change to a comment is refused; it has a refusal code.
 */
final class CommentRefused extends RuntimeException
{
    private function __construct(public readonly string $refusal, string $message)
    {
        parent::__construct($message);
    }

    /**
     * Refuses a text that is empty or too long.
     */
    public static function invalidText(string $value): self
    {
        return new self('comment.invalid_text', "A comment's text holds 1 to 4000 characters, not \"{$value}\".");
    }
}
