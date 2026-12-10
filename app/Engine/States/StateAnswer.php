<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Drivers\Enums\HookDecision;

/**
 * What a state yields to decide a hook: it lets the program go on, or stops it with a reason.
 */
final readonly class StateAnswer
{
    private function __construct(public HookDecision $decision, public string $reason) {}

    /**
     * An answer that allows.
     */
    public static function allow(): self
    {
        return new self(HookDecision::Allow, '');
    }

    /**
     * An answer that denies, with the reason.
     */
    public static function deny(string $reason): self
    {
        return new self(HookDecision::Deny, $reason);
    }
}
