<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Projects\Models\Project;
use App\Shell\Dtos\RuleBundle;
use App\Shell\Models\ModuleRuleBundle;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ModuleRuleBundle records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ModuleRuleBundle>
 *
 * @method ModuleRuleBundleResolver<ModuleRuleBundle> one(string $id)
 * @method ModuleRuleBundleResolver<Option<ModuleRuleBundle>> option(string $id)
 * @method ModuleRuleBundleResolver collection(string ...$ids)
 * @method ModuleRuleBundleResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forBundle(Project $project, RuleBundle $bundle)
 * @method ScopedRecordSelection atMost(int $limit)
 *
 * @phpstan-method ModuleRuleBundleResolver<Collection<int, ModuleRuleBundle>> collection(string ...$ids)
 * @phpstan-method ModuleRuleBundleResolver<LengthAwarePaginator<int, ModuleRuleBundle>> paginator(RecordPage $page, string ...$ids)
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
    protected static function scopeForBundle(Project $project, RuleBundle $bundle): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->inProject($project->id)->ofBundle($bundle));
    }

    /**
     * The module rule bundles, at most this many.
     *
     * @return ScopedRecordSelection<ModuleRuleBundle>
     */
    protected static function scopeAtMost(int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->limit($limit));
    }
}
