<?php

declare(strict_types=1);

namespace Domain\Rules\Events;

/**
 * A rule was created.
 */
final readonly class RuleCreated implements RuleEvent
{
    public function __construct(public string $ruleId, public int $number) {}
}
