<?php

declare(strict_types=1);

namespace Domain\Rules\Events;

use App\States\Contracts\Events\Event;
use Domain\Rules\RuleEntity;

/**
 * A fact about project rules: every event of that subject implements it, so a listener typed on it receives them all.
 */
interface RuleEvent extends Event, RuleEntity
{
    public string $ruleId { get; }
}
