<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\DenyRule;

use Domain\Rules\RuleCommand;

/**
 * The user denies a proposed rule, so it never holds.
 *
 * @extends RuleCommand<null>
 *
 * @deprecated
 */
final readonly class DenyRuleCommand extends RuleCommand
{
    public function __construct(public string $ruleId) {}
}
