<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Concerns;

use App\Deprecated\Access\Exceptions\ClassificationUnavailable;
use App\Deprecated\Resolvers\Shell\ClassificationRuleResolver;
use App\Deprecated\Resolvers\Shell\ModuleRuleBundleResolver;
use App\Deprecated\Shell\Dtos\RuleBundle;
use App\Deprecated\Shell\Models\ClassificationRule;
use App\Deprecated\Shell\Models\ModuleRuleBundle;
use App\Deprecated\Shell\Models\RuleRevision;
use App\Deprecated\Shell\ShellRuleRegistry;
use Illuminate\Database\QueryException;

/**
 * Reads the project's active rule revisions and its approved module bundles, and the rule registry they make with
 * Core's built-ins; a store that cannot be read refuses classification. The class using it takes the startup
 * ShellRuleRegistry named startupRules, an ActiveRuleSet named activeRules and an AgentTextRenderer named texts.
 *
 * @deprecated
 */
trait ResolvesProjectRules
{
    /**
     * @return list<RuleRevision>
     *
     * @throws ClassificationUnavailable
     */
    private function activeRuleRevisions(): array
    {
        try {
            $rules = ClassificationRuleResolver::activeWithRevision(1_000)->many()->resolve();
        } catch (QueryException $failure) {
            throw ClassificationUnavailable::storeFailed($failure, $this->texts);
        }

        $revisions = $rules->map(static fn (ClassificationRule $rule) => $rule->activeRevision);

        return [...$revisions];
    }

    /**
     * The active revisions of one operation, with the reader and proof a check was approved with.
     *
     * @return list<RuleRevision>
     *
     * @throws ClassificationUnavailable
     */
    private function approvedRevisionsFor(string $operation): array
    {
        $revisions = [];

        foreach ($this->activeRuleRevisions() as $revision) {
            $isSameOperation = $revision->payload->operation() === $operation;

            if ($isSameOperation) {
                $revisions[] = $revision;
            }
        }

        return $revisions;
    }

    /**
     * @return list<ModuleRuleBundle>
     *
     * @throws ClassificationUnavailable
     */
    private function approvedRuleBundles(): array
    {
        try {
            $bundles = ModuleRuleBundleResolver::atMost(500)->many()->resolve();
        } catch (QueryException $failure) {
            throw ClassificationUnavailable::storeFailed($failure, $this->texts);
        }

        return [...$bundles->values()];
    }

    /**
     * The rules the project classifies with: Core's built-ins, the bundles the owner activated at their exact digest,
     * and the project's active approved rules.
     *
     * @throws ClassificationUnavailable
     */
    private function projectRuleRegistry(): ShellRuleRegistry
    {
        $approvals = $this->approvedRuleBundles();
        $approved = [];

        foreach ($this->startupRules->bundles() as $bundle) {
            if ($this->isApprovedBundle($bundle, $approvals)) {
                $approved[] = $bundle;
            }
        }

        $revisions = $this->activeRuleRevisions();
        $rules = array_map(static fn (RuleRevision $revision) => $revision->payload, $revisions);

        return $this->activeRules->registry($rules, $approved);
    }

    /**
     * @param  list<ModuleRuleBundle>  $approvals
     */
    private function isApprovedBundle(RuleBundle $bundle, array $approvals): bool
    {
        return array_any($approvals, static fn (ModuleRuleBundle $record) => $record->approves($bundle));
    }
}
