<?php

declare(strict_types=1);

namespace Domain\Questions\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Domains\Concerns\StaysEnded;
use App\Http\Enums\IconStatus;
use App\Http\Enums\StateTone;

/**
 * The status of a question. Answered and Cancelled end it.
 */
enum QuestionStatus: string
{
    use ComparesSelf;
    use StaysEnded;

    case Open = 'open';
    case Answered = 'answered';
    case Revoked = 'withdrawn';

    /**
     * The word a question's status is shown by.
     */
    public function label(): string
    {
        return match ($this) {
            self::Open => __('questions.status.label.waiting_for_an'),
            self::Answered => __('questions.status.label.answered'),
            self::Revoked => __('questions.status.label.withdrawn'),
        };
    }

    /**
     * The tone the status shows in.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::Open => StateTone::Warn,
            self::Answered => StateTone::Good,
            self::Revoked => StateTone::Quiet,
        };
    }

    /**
     * The state the question's icon shows.
     */
    public function iconStatus(): IconStatus
    {
        return match ($this) {
            self::Open => IconStatus::Waiting,
            self::Answered => IconStatus::Done,
            self::Revoked => IconStatus::Cancelled,
        };
    }

    /**
     * Whether the question has ended.
     */
    public function isEnded(): bool
    {
        return $this === self::Answered || $this === self::Revoked;
    }
}
