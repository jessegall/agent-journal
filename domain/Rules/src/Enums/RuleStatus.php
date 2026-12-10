<?php

declare(strict_types=1);

namespace Domain\Rules\Enums;

/**
 * Where a rule stands: proposed, active, refused or removed. Only an active rule reaches the agents.
 *
 * @deprecated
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
}
