<?php

declare(strict_types=1);

namespace Domain\Rules\Enums;

use App\Http\Components\Text\Enums\BadgeTone;

/**
 * Where a rule stands: proposed, active, refused or removed. Only an active rule reaches the agents.
 */
enum RuleStatus: string
{
    case Proposed = 'proposed';
    case Active = 'active';
    case Refused = 'denied';
    case Removed = 'removed';

    /**
     * The state as a list and a reader show it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Proposed => 'Proposed',
            self::Active => 'Active',
            self::Refused => 'Denied',
            self::Removed => 'Removed',
        };
    }

    /**
     * The tone of the state's badge: a proposal waits, an active rule holds, the rest are over.
     */
    public function tone(): BadgeTone
    {
        return match ($this) {
            self::Proposed => BadgeTone::Busy,
            self::Active => BadgeTone::Good,
            self::Refused, self::Removed => BadgeTone::Quiet,
        };
    }
}
