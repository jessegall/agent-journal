<?php

declare(strict_types=1);

namespace Domain\Questions\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Whether what a question shows was accepted or refused.
 */
enum QuestionVerdict: string
{
    use ComparesSelf;

    case Accepted = 'accepted';
    case Denied = 'denied';

    /**
     * The word it is shown by.
     */
    public function label(): string
    {
        return match ($this) {
            self::Accepted => __('questions.verdict.accepted'),
            self::Denied => __('questions.verdict.denied'),
        };
    }
}
