<?php

declare(strict_types=1);

namespace Domain\Rules\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Domains\Concerns\StaysEnded;
use App\Http\Enums\IconStatus;
use App\Http\Enums\StateTone;

/**
 * The status of a rule. Refused end it.
 */
enum RuleStatus: string
{
    use ComparesSelf;
    use StaysEnded;

    case Proposed = 'proposed';
    case Active = 'active';
    case Refused = 'refused';

    /**
     * The word a rule's row names its status by.
     */
    public function label(): string
    {
        return match ($this) {
            self::Proposed => __('rules.status.label.proposed'),
            self::Active => __('rules.status.label.active'),
            self::Refused => __('rules.status.label.denied'),
        };
    }

    /**
     * The state the rule's icon shows.
     */
    public function iconStatus(): IconStatus
    {
        return match ($this) {
            self::Proposed => IconStatus::Waiting,
            self::Active => IconStatus::Open,
            self::Refused => IconStatus::Cancelled,
        };
    }

    /**
     * The tone a rule's state badge shows in.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::Proposed => StateTone::Waiting,
            self::Active => StateTone::Good,
            self::Refused => StateTone::Quiet,
        };
    }

    /**
     * Whether the rule has ended.
     */
    public function isEnded(): bool
    {
        return $this === self::Refused;
    }
}
