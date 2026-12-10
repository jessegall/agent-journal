<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\ProposeRule;

use App\Projects\Dtos\ProjectOwner;
use App\Projects\ProjectTarget;
use App\Support\Data\RecordIdentity;
use Domain\Rules\RuleCommand;
use PhpOption\Option;

/**
 * Proposes a rule of a project with its text; it holds only once the user approves it.
 *
 * @extends RuleCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class ProposeRuleCommand extends RuleCommand implements ProjectTarget
{
    public function __construct(
        public string $projectId,
        public string $text,
        public string $reason,
        public string|null $replacesRuleId = null,
    ) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::forProject($this->projectId);
    }

    /**
     * The id of the rule this one would replace, none when it replaces no rule.
     *
     * @return Option<string>
     */
    public function replacedRuleId(): Option
    {
        return Option::fromValue($this->replacesRuleId);
    }
}
