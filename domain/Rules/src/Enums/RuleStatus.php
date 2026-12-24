<?php

declare(strict_types=1);

namespace Domain\Rules\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Domains\Concerns\StaysEnded;
use App\Http\Data\ListItemGroupData;
use App\Http\Enums\IconStatus;
use App\Http\Enums\StateTone;
use App\Http\Pages\Contracts\ListedStatus;
use Override;

/**
 * The status of a rule. Refused end it.
 */
enum RuleStatus: string implements ListedStatus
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
     * The group a rule of the status stands in, the denied ones folded.
     */
    #[Override]
    public function group(): ListItemGroupData
    {
        return ListItemGroupData::ofStatus($this, $this->label(), self::cases(), $this->isEnded());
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
