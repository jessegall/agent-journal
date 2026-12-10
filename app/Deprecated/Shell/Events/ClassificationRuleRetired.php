<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Events;

use App\Deprecated\Shell\Contracts\ClassificationRuleEvent;
use App\Deprecated\Shell\Events\ShellEvent;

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
