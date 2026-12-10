<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\RemoveRule;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use Domain\Rules\Policies\RulePolicy;
use Domain\Rules\RuleCommand;

/**
 * Ends a rule, so it no longer holds. Only the user may: an agent is refused on every surface.
 *
 * @extends RuleCommand<null>
 */
#[Authorize(RulePolicy::class, AccessType::Delete)]
final readonly class RemoveRuleCommand extends RuleCommand
{
    public function __construct(public string $ruleId) {}
}
