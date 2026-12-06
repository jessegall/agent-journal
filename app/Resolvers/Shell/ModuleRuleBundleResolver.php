<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Projects\Models\Project;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Shell\Generated\ModuleRuleBundleResolverMakers;
use App\Shell\Dtos\RuleBundle;
use App\Shell\Models\ModuleRuleBundle;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ModuleRuleBundle records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ModuleRuleBundleResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<ModuleRuleBundle>
 *
 * @method static ModuleRuleBundleResolver<ModuleRuleBundle> & RecordResolver<ModuleRuleBundle> oneById(string $id)
 * @method static ModuleRuleBundleResolver<Option<ModuleRuleBundle>> & OptionResolver<ModuleRuleBundle> optionalById(string $id)
 * @method static ModuleRuleBundleResolver<Collection<int, ModuleRuleBundle>> & CollectionResolver<ModuleRuleBundle> manyById(string ...$ids)
 * @method static ModuleRuleBundleResolver<LengthAwarePaginator<int, ModuleRuleBundle>> & PaginatorResolver<ModuleRuleBundle> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<ModuleRuleBundle, ModuleRuleBundleResolver<ModuleRuleBundle> & RecordResolver<ModuleRuleBundle>, ModuleRuleBundleResolver<Option<ModuleRuleBundle>> & OptionResolver<ModuleRuleBundle>, ModuleRuleBundleResolver<Collection<int, ModuleRuleBundle>> & CollectionResolver<ModuleRuleBundle>, ModuleRuleBundleResolver<LengthAwarePaginator<int, ModuleRuleBundle>> & PaginatorResolver<ModuleRuleBundle>> forBundle(Project $project, RuleBundle $bundle)
 * @method static ScopedRecordSelection<ModuleRuleBundle, ModuleRuleBundleResolver<ModuleRuleBundle> & RecordResolver<ModuleRuleBundle>, ModuleRuleBundleResolver<Option<ModuleRuleBundle>> & OptionResolver<ModuleRuleBundle>, ModuleRuleBundleResolver<Collection<int, ModuleRuleBundle>> & CollectionResolver<ModuleRuleBundle>, ModuleRuleBundleResolver<LengthAwarePaginator<int, ModuleRuleBundle>> & PaginatorResolver<ModuleRuleBundle>> atMost(int $limit)
 */
class ModuleRuleBundleResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ModuleRuleBundleResolverMakers<T>
     */
    use ModuleRuleBundleResolverMakers;

    /**
     * The project's approval of this bundle.
     *
     * @return ScopedRecordSelection<ModuleRuleBundle, ModuleRuleBundleResolver<ModuleRuleBundle> & RecordResolver<ModuleRuleBundle>, ModuleRuleBundleResolver<Option<ModuleRuleBundle>> & OptionResolver<ModuleRuleBundle>, ModuleRuleBundleResolver<Collection<int, ModuleRuleBundle>> & CollectionResolver<ModuleRuleBundle>, ModuleRuleBundleResolver<LengthAwarePaginator<int, ModuleRuleBundle>> & PaginatorResolver<ModuleRuleBundle>>
     */
    protected static function scopeForBundle(Project $project, RuleBundle $bundle): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->inProject($project->id)->ofBundle($bundle));
    }

    /**
     * The module rule bundles, at most this many.
     *
     * @return ScopedRecordSelection<ModuleRuleBundle, ModuleRuleBundleResolver<ModuleRuleBundle> & RecordResolver<ModuleRuleBundle>, ModuleRuleBundleResolver<Option<ModuleRuleBundle>> & OptionResolver<ModuleRuleBundle>, ModuleRuleBundleResolver<Collection<int, ModuleRuleBundle>> & CollectionResolver<ModuleRuleBundle>, ModuleRuleBundleResolver<LengthAwarePaginator<int, ModuleRuleBundle>> & PaginatorResolver<ModuleRuleBundle>>
     */
    protected static function scopeAtMost(int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->limit($limit));
    }
}
