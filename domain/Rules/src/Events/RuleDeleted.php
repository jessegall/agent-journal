<?php

declare(strict_types=1);

namespace Domain\Rules\Events;

/**
 * A rule was deleted.
 */
final readonly class RuleDeleted implements RuleEvent
{
    public function __construct(public string $ruleId, public int $number) {}
}
