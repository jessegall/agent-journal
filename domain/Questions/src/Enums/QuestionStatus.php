<?php

declare(strict_types=1);

namespace Domain\Questions\Enums;

use App\Engine\Domains\Concerns\StaysEnded;

/**
 * The status of a question. Answered and Cancelled end it.
 */
enum QuestionStatus: string
{
    use StaysEnded;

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
