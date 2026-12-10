<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\RemoveRule;

use Domain\Rules\RuleCommand;

/**
 * Ends a rule, so it no longer holds. Only the user may: an agent is refused on every surface.
 *
 * @extends RuleCommand<null>
 *
 * @deprecated
 */
final readonly class RemoveRuleCommand extends RuleCommand
{
    public function __construct(public string $ruleId) {}
}
