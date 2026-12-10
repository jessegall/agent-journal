<?php

declare(strict_types=1);

namespace Domain\Questions\Exceptions;

use RuntimeException;

/**
 * A question refused a change, with the refusal code a caller answers by.
 */
final class QuestionRefused extends RuntimeException
{
    private function __construct(public readonly string $refusal, string $message)
    {
        parent::__construct($message);
    }

    public static function invalidTitle(string $value): self
    {
        return new self('question.invalid_title', "A question's title holds 1 to 60 characters, not \"{$value}\".");
    }

    public static function ended(int $number, string $status): self
    {
        return new self('question.ended', "Question {$number} has ended; it cannot move to {$status}.");
    }
}
