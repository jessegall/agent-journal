<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\ApproveRule;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\ProjectTarget;
use App\Projects\ReadsProjectTarget;
use Domain\Rules\Policies\RulePolicy;
use Domain\Rules\RuleCommand;

/**
 * The user approves a proposed rule for its own project or as Global, so it holds from now on.
 *
 * @extends RuleCommand<null>
 */
#[Authorize(RulePolicy::class, AccessType::Edit)]
final readonly class ApproveRuleCommand extends RuleCommand implements ProjectTarget
{
    use ReadsProjectTarget;

    /**
     * @param  string  $ownerKey  the proposal's own project id, or the Global key to approve it for every project
     */
    public function __construct(public string $ruleId, public string $ownerKey) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::fromKey($this->ownerKey);
    }
}
