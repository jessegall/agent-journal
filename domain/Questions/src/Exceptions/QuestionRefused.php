<?php

declare(strict_types=1);

namespace Domain\Questions\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to a question is refused.
 */
final class QuestionRefused extends DomainRefusal
{
    /**
     * The refusal for moving a question that has ended.
     */
    public static function ended(int $number, string $status): self
    {
        return new self('question.ended', "Question {$number} has ended; it cannot move to {$status}.");
    }

    /**
     * The refusal for calling a question answered without giving its answer.
     */
    public static function withoutAnswer(int $number): self
    {
        return new self('question.without_answer', "Question {$number} has no answer. Answer it to end it as answered.");
    }
}
