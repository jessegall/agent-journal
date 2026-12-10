<?php

declare(strict_types=1);

namespace App\Shell\Events;

use App\Shell\Contracts\ClassificationRuleEvent;

/**
 * A command classification rule was retired for the reason given.
 *
 * @deprecated
 */
final readonly class ClassificationRuleRetired implements ClassificationRuleEvent, ShellEvent
{
    public function __construct(
        public string $ruleId,
        public string $reason,
    ) {}
}
