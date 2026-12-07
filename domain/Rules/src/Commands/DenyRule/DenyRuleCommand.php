<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\DenyRule;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use Domain\Rules\Policies\RulePolicy;
use Domain\Rules\RuleCommand;

/**
 * The user denies a proposed rule, so it never holds.
 *
 * @extends RuleCommand<null>
 */
#[HandledBy(DenyRuleHandler::class)]
#[Authorize(RulePolicy::class, AccessType::Edit)]
final readonly class DenyRuleCommand extends RuleCommand
{
    public function __construct(public string $ruleId) {}
}
