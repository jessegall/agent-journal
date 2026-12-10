<?php

declare(strict_types=1);

namespace Domain\Rules\Events;

/**
 * A rule changed.
 */
final readonly class RuleUpdated implements RuleEvent
{
    public function __construct(public string $ruleId, public int $number) {}
}
