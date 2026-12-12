<?php

declare(strict_types=1);

namespace Domain\Chat\Exceptions;

use RuntimeException;

/**
 * Thrown when an answer is refused because its question was not asked in the chat.
 */
final class ChatQuestionRefused extends RuntimeException
{
    private function __construct(public readonly string $refusal, string $message)
    {
        parent::__construct($message);
    }

    /**
     * The refusal for a question the chat does not hold.
     */
    public static function ofAnotherChat(): self
    {
        return new self('chat.question_of_another_chat', 'This question was not asked in this chat.');
    }
}
