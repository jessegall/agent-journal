<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Models\Support\JournalBuilder;
use App\Resolvers\Shell\Concerns\ModuleRuleBundleResolverIdeSupport;
use App\Resolvers\Shell\Scopes\ModuleRuleBundleResolverScopes;
use App\Shell\Models\ModuleRuleBundle;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use Carbon\CarbonImmutable;

/**
 * The ModuleRuleBundle records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ModuleRuleBundle>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static ModuleRuleBundleResolver<ModuleRuleBundle> one(string $id)
 * @method static ModuleRuleBundleResolver<Option<ModuleRuleBundle>> option(string $id)
 * @method static ModuleRuleBundleResolver<Collection<int, ModuleRuleBundle>> collection(string|iterable ...$ids)
 * @method ModuleRuleBundleResolver<T> byId(string $id)
 * @method ModuleRuleBundleResolver<T> byIds(list<string> $ids)
 * @method ModuleRuleBundleResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ModuleRuleBundleResolver<T> ignoringMissing()
 * @method ModuleRuleBundleResolver<T> acrossProjects()
 * @method ModuleRuleBundleResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ModuleRuleBundleResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ModuleRuleBundleResolver<T> oldestFirst()
 * @method ModuleRuleBundleResolver<T> newestFirst()
 * @method ModuleRuleBundleResolver<T> updatedSince(CarbonImmutable $moment)
 * @method ModuleRuleBundleResolver<T> ofProject(string $projectId)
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
     * The module rule bundles, at most this many.
     *
     * @return ScopedRecordSelection<ModuleRuleBundle>
     */
    public static function atMost(int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->limit($limit));
    }
}
