<?php

declare(strict_types=1);

namespace Domain\Questions\Enums;

/**
 * Where a question stands. Answered and Withdrawn end it.
 */
enum QuestionStatus: string
{
    case Open = 'open';
    case Answered = 'answered';
    case Withdrawn = 'withdrawn';

    /**
     * Whether the question has ended.
     */
    public function isEnded(): bool
    {
        return $this === self::Answered || $this === self::Withdrawn;
    }
}
