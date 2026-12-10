<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Events;

use App\Deprecated\Shell\Contracts\ClassificationRuleEvent;
use App\Deprecated\Shell\Events\ShellEvent;

/**
 * A command classification rule took a revision as its active one.
 *
 * @deprecated
 */
final readonly class ClassificationRuleActivated implements ClassificationRuleEvent, ShellEvent
{
    public function __construct(public string $ruleId) {}
}
