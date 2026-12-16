<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What the journal answers a hook call.
 */
enum HookDecision: string
{
    use ComparesSelf;
    case Allow = 'allow';
    case Deny = 'deny';
    case Neutral = 'neutral';
    case Stop = 'stop';

    /**
     * How strongly the decision holds against another answer of the same frame: a stop over a deny over an allow.
     */
    public function rank(): int
    {
        return match ($this) {
            self::Neutral => 0,
            self::Allow => 1,
            self::Deny => 2,
            self::Stop => 3,
        };
    }

    /**
     * Whether the decision keeps the program from going on as it requested.
     */
    public function isRefusal(): bool
    {
        return $this === self::Deny || $this === self::Stop;
    }
}
