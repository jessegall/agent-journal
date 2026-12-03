<?php

declare(strict_types=1);

namespace App\Shell\Events;

use App\Processes\Events\ProcessEvent;
use App\Shell\Contracts\ClassificationRuleEvent;

/**
 * A command classification rule was retired for the reason given.
 */
final readonly class ClassificationRuleRetired implements ClassificationRuleEvent, ProcessEvent
{
    public function __construct(
        public string $ruleId,
        public string $reason,
    ) {}
}
