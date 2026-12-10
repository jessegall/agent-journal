<?php

declare(strict_types=1);

namespace App\Shell\Events;

use App\Shell\Contracts\ClassificationRuleEvent;

/**
 * A command classification rule was restored from an earlier revision.
 *
 * @deprecated
 */
final readonly class ClassificationRuleRestored implements ClassificationRuleEvent, ShellEvent
{
    public function __construct(public string $ruleId) {}
}
