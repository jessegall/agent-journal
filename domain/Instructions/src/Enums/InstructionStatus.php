<?php

declare(strict_types=1);

namespace Domain\Instructions\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Domains\Concerns\StaysEnded;
use App\Http\Data\ListItemGroupData;
use App\Http\Enums\IconStatus;
use App\Http\Enums\StateTone;
use App\Http\Pages\Contracts\ListedStatus;
use Override;

/**
 * How far an instruction is: agents follow an active one alone, and a refused one never comes back.
 */
enum InstructionStatus: string implements ListedStatus
{
    use ComparesSelf;
    use StaysEnded;

    case Proposed = 'proposed';
    case Active = 'active';
    case Refused = 'refused';

    /**
     * The word an instruction's row names its status by.
     */
    public function label(): string
    {
        return match ($this) {
            self::Proposed => __('instructions.status.proposed'),
            self::Active => __('instructions.status.active'),
            self::Refused => __('instructions.status.refused'),
        };
    }

    /**
     * The group an instruction of the status stands in, the refused ones folded.
     */
    #[Override]
    public function group(): ListItemGroupData
    {
        return ListItemGroupData::ofStatus($this, $this->label(), self::cases(), $this->isEnded());
    }

    /**
     * The state the icon of the instruction shows.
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
     * The tone its state badge shows in.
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
     * Whether it has ended.
     */
    public function isEnded(): bool
    {
        return $this === self::Refused;
    }
}
