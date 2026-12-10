<?php

declare(strict_types=1);

namespace App\Shell\Events;

use App\Shell\Contracts\ClassificationRuleEvent;

/**
 * A command classification rule took a revision as its active one.
 *
 * @deprecated
 */
final readonly class ClassificationRuleActivated implements ClassificationRuleEvent, ShellEvent
{
    public function __construct(public string $ruleId) {}
}
