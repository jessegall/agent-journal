<?php

declare(strict_types=1);

namespace Domain\Rules\Enums;

use App\Engine\Domains\Concerns\EndsOnce;

/**
 * The status of a rule. Refused end it.
 */
enum RuleStatus: string
{
    use EndsOnce;

    case Proposed = 'proposed';
    case Active = 'active';
    case Refused = 'refused';

    /**
     * The word a rule's row names its status by.
     */
    public function label(): string
    {
        return match ($this) {
            self::Proposed => 'Proposed',
            self::Active => 'Active',
            self::Refused => 'Denied',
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
