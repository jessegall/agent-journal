<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Projects\Models\Project;
use App\Shell\Dtos\RuleBundle;
use App\Shell\Models\ModuleRuleBundle;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;

/**
 * The ModuleRuleBundle records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ModuleRuleBundle>
 */
class ModuleRuleBundleResolver extends ModelResolver
{
    /**
     * @return class-string<ModuleRuleBundle>
     */
    public static function modelClass(): string
    {
        return ModuleRuleBundle::class;
    }

    /**
     * The project's approval of this bundle.
     *
     * @return ScopedRecordSelection<ModuleRuleBundle>
     */
    public static function forBundle(Project $project, RuleBundle $bundle): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->inProject($project->id)->ofBundle($bundle));
    }

    /**
     * The module rule bundles, at most this many.
     *
     * @return ScopedRecordSelection<ModuleRuleBundle>
     */
    public static function atMost(int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->limit($limit));
    }
}
