<?php

declare(strict_types=1);

namespace Domain\Questions\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Domains\Concerns\StaysEnded;
use App\Http\Data\ListItemGroupData;
use App\Http\Enums\IconStatus;
use App\Http\Enums\StateTone;
use App\Http\Pages\Contracts\ListedStatus;
use Override;

/**
 * The status of a question. Answered and Cancelled end it.
 */
enum QuestionStatus: string implements ListedStatus
{
    use ComparesSelf;
    use StaysEnded;

    case Open = 'open';
    case Answered = 'answered';
    case Withdrawn = 'withdrawn';

    /**
     * The statuses in the order their groups stand; a revoked question stands among the answered ones.
     */
    private const array GROUP_ORDER = [self::Open, self::Answered];

    /**
     * The word a question's status is shown by.
     */
    public function label(): string
    {
        return match ($this) {
            self::Open => __('questions.status.label.open'),
            self::Answered => __('questions.status.label.answered'),
            self::Withdrawn => __('questions.status.label.withdrawn'),
        };
    }

    /**
     * The group a question of the status stands in, those that ended folded.
     */
    #[Override]
    public function group(): ListItemGroupData
    {
        $group = $this->isEnded() ? self::Answered : $this;

        return ListItemGroupData::ofStatus($group, $group->label(), self::GROUP_ORDER, $this->isEnded());
    }

    /**
     * The tone the status shows in.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::Open => StateTone::Warn,
            self::Answered => StateTone::Good,
            self::Withdrawn => StateTone::Quiet,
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
            self::Withdrawn => IconStatus::Cancelled,
        };
    }

    /**
     * Whether the question has ended.
     */
    public function isEnded(): bool
    {
        return $this === self::Answered || $this === self::Withdrawn;
    }
}
