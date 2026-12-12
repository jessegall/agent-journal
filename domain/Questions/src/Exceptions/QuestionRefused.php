<?php

declare(strict_types=1);

namespace Domain\Questions\Exceptions;

use RuntimeException;

/**
 * Thrown when a change to a question is refused; it has a refusal code.
 */
final class QuestionRefused extends RuntimeException
{
    private function __construct(public readonly string $refusal, string $message)
    {
        parent::__construct($message);
    }

    /**
     * The refusal for a question's title that is empty or too long.
     */
    public static function invalidTitle(string $value): self
    {
        return new self('question.invalid_title', "A question's title holds 1 to 60 characters, not \"{$value}\".");
    }

    /**
     * The refusal for moving a question that has ended.
     */
    public static function ended(int $number, string $status): self
    {
        return new self('question.ended', "Question {$number} has ended; it cannot move to {$status}.");
    }

    /**
     * The refusal for an answer that says nothing.
     */
    public static function emptyAnswer(int $number): self
    {
        return new self('question.empty_answer', "The answer to question {$number} is empty.");
    }

    /**
     * The refusal for calling a question answered without giving its answer.
     */
    public static function withoutAnswer(int $number): self
    {
        return new self('question.without_answer', "Question {$number} has no answer. Answer it to end it as answered.");
    }
}
