<?php

declare(strict_types=1);

namespace Domain\Chat\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when an answer is refused because its question was not asked in the chat.
 */
final class ChatQuestionRefused extends DomainRefusal
{
    /**
     * The refusal for a question the chat does not hold.
     */
    public static function ofAnotherChat(): self
    {
        return new self('chat.question_of_another_chat', 'This question was not asked in this chat.');
    }
}
