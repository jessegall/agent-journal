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

    public static function allow(): self
    {
        return new self(HookDecision::Allow, '');
    }

    public static function deny(string $reason): self
    {
        return new self(HookDecision::Deny, $reason);
    }
}
