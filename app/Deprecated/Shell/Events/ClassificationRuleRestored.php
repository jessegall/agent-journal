<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Events;

use App\Deprecated\Shell\Contracts\ClassificationRuleEvent;
use App\Deprecated\Shell\Events\ShellEvent;

/**
 * A command classification rule was restored from an earlier revision.
 *
 * @deprecated
 */
final readonly class ClassificationRuleRestored implements ClassificationRuleEvent, ShellEvent
{
    public function __construct(public string $ruleId) {}
}
