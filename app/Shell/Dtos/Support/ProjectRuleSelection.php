<?php

declare(strict_types=1);

namespace App\Shell\Dtos\Support;

use App\Projects\Models\Project;
use App\Shell\Data\RuleScope;
use App\Shell\Data\ShellRule;

/**
 * The classification a caller asks for: the project, and the scope and id of the rule it classifies.
 */
final readonly class ProjectRuleSelection
{
    public function __construct(
        public string $projectId,
        public RuleScope $scope,
        public string $ruleId,
    ) {}

    public static function of(Project $project, ShellRule $rule): self
    {
        return new self($project->id, $rule->scope, $rule->id);
    }
}
