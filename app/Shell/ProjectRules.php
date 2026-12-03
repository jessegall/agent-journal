<?php

declare(strict_types=1);

namespace App\Shell;

use App\Access\Exceptions\ClassificationUnavailable;
use App\Actors\Contracts\AgentTextRenderer;
use App\Shell\Models\ClassificationRule;
use App\Shell\Models\ModuleRuleBundle;
use App\Shell\Models\RuleRevision;
use Illuminate\Database\QueryException;

/**
 * The selected project's active rule revisions, with the reader and proof each check was approved with, and its
 * approved module bundles, read through named scopes; a store that cannot be read refuses classification.
 */
final readonly class ProjectRules
{
    public function __construct(private AgentTextRenderer $texts) {}

    /**
     * @return list<RuleRevision>
     *
     * @throws ClassificationUnavailable
     */
    public function activeRevisions(): array
    {
        try {
            $revisions = ClassificationRule::query()
                ->active()
                ->withActiveRevision()
                ->limit(1_000)
                ->get()
                ->map(fn (ClassificationRule $rule) => $rule->activeRevision);

            return array_values($revisions->all());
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
            return array_values(
                ModuleRuleBundle::query()->limit(500)->get()->all(),
            );
        } catch (QueryException $failure) {
            throw ClassificationUnavailable::storeFailed($failure, $this->texts);
        }
    }
}
