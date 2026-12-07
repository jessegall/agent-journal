<?php

declare(strict_types=1);

namespace App\Shell;

use App\Access\Exceptions\ClassificationUnavailable;
use App\Actors\Contracts\AgentTextRenderer;
use App\Shell\Data\RuleReference;
use App\Shell\Data\ShellRule;
use App\Shell\Dtos\RuleBundle;
use App\Shell\Exceptions\ShellRuleConflict;
use App\Shell\Models\ModuleRuleBundle;
use App\Shell\Models\RuleRevision;

/**
 * The rules one request classifies with: Core's built-ins, the module bundles the
 * project owner activated at their exact digest, and the project's active approved rules, exact replacements included.
 * It is bound per request and read from the store each time, never shared between projects.
 */
final readonly class ActiveRuleSet
{
    public function __construct(
        private ShellRuleRegistry $startup,
        private ProjectRuleReader $project,
        private AgentTextRenderer $texts,
    ) {}

    /**
     * @throws ClassificationUnavailable
     */
    public function registry(): ShellRuleRegistry
    {
        $approvals = $this->project->approvedBundles();

        $bundles = array_filter(
            $this->startup->bundles(),
            fn (RuleBundle $bundle) => $this->isApproved($bundle, $approvals),
        );

        $approved = array_values($bundles);

        try {
            return $this->startup->withApprovedBundles(...$approved)->withRules(...$this->projectRules());
        } catch (ShellRuleConflict $conflict) {
            throw ClassificationUnavailable::conflicting($conflict, $this->texts);
        }
    }

    /**
     * The approved revision active for an operation, with the reader and proof a check was approved with, or none.
     *
     * @return list<RuleRevision>
     *
     * @throws ClassificationUnavailable
     */
    public function approvedFor(string $operation): array
    {
        $activeRevisions = array_filter(
            $this->project->activeRevisions(),
            fn (RuleRevision $revision) => $revision->payload->operation() === $operation,
        );

        return array_values($activeRevisions);
    }

    /**
     * The rule revisions the project's rules replace but no owner declares any more, as after a module was removed.
     *
     * @return list<RuleReference>
     *
     * @throws ClassificationUnavailable
     */
    public function missingReplacements(): array
    {
        $known = $this->startup->declaredRules();
        $missing = [];

        foreach ($this->projectRules() as $rule) {
            foreach ($rule->replaces as $replaced) {
                if (! $this->hasReplacement($known, $replaced)) {
                    $missing[] = $replaced;
                }
            }
        }

        return $missing;
    }

    /** @param list<ShellRule> $known */
    private function hasReplacement(array $known, RuleReference $replaced): bool
    {
        return array_any($known, fn (ShellRule $other): bool => $replaced->names($other));
    }

    /**
     * @return list<ShellRule>
     *
     * @throws ClassificationUnavailable
     */
    private function projectRules(): array
    {
        $revisions = $this->project->activeRevisions();

        return array_map(fn (RuleRevision $revision) => $revision->payload, $revisions);
    }

    /**
     * @param  list<ModuleRuleBundle>  $approvals
     */
    private function isApproved(RuleBundle $bundle, array $approvals): bool
    {
        return array_any(
            $approvals,
            fn (ModuleRuleBundle $record) => $record->approves($bundle),
        );
    }
}
