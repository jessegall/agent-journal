<?php

declare(strict_types=1);

namespace App\Shell\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Shell\Contracts\ClassificationRuleEvent;

/**
 * A command classification rule was restored from an earlier revision.
 */
final readonly class ClassificationRuleRestored implements ClassificationRuleEvent, ShellEvent
{
    use DefersUntilCommit;

    public function __construct(public string $ruleId) {}
}
