<?php

declare(strict_types=1);

namespace App\Shell;

use App\Access\Exceptions\ClassificationUnavailable;
use App\Actors\Contracts\AgentTextRenderer;
use App\Resolvers\Shell\ClassificationRuleResolver;
use App\Resolvers\Shell\ModuleRuleBundleResolver;
use App\Shell\Models\ClassificationRule;
use App\Shell\Models\ModuleRuleBundle;
use App\Shell\Models\RuleRevision;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Database\QueryException;

/**
 * The selected project's active rule revisions, with the reader and proof each check was approved with, and its
 * approved module bundles, read through named scopes; a store that cannot be read refuses classification.
 */
final readonly class ProjectRuleStore
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ClassificationRuleResolver $rule,

        #[Resolver]
        private ModuleRuleBundleResolver $bundle,

        // ----------[ Dependencies ]----------

        private AgentTextRenderer $texts,

    ) {}

    /**
     * @return list<RuleRevision>
     *
     * @throws ClassificationUnavailable
     */
    public function activeRevisions(): array
    {
        try {
            $active = $this->rule->activeWithRevision(1_000);
            $rules = $active->many()->resolve();
            $revisions = $rules->map(fn (ClassificationRule $rule) => $rule->activeRevision);

            return [...$revisions];
        } catch (QueryException $failure) {
            throw ClassificationUnavailable::storeFailed($failure, $this->texts);
        }
    }

    /**
     * @return list<ModuleRuleBundle>
     *
     * @throws ClassificationUnavailable
     */
    public function approvedBundles(): array
    {
        try {
            $approved = $this->bundle->atMost(500);
            $bundles = $approved->many()->resolve();

            return [...$bundles->values()];
        } catch (QueryException $failure) {
            throw ClassificationUnavailable::storeFailed($failure, $this->texts);
        }
    }
}
