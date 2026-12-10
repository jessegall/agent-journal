<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Shell;

use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Shell\Models\ModuleRuleBundle;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use App\Deprecated\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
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
 * Written by php tools/refactor resolver-methods:
 *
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
 *
 * @deprecated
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
     * The record of the id; a missing one is refused by name.
     *
     * @return ModuleRuleBundleResolver<ModuleRuleBundle>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return ModuleRuleBundleResolver<Option<ModuleRuleBundle>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ModuleRuleBundleResolver<Collection<int, ModuleRuleBundle>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ModuleRuleBundleResolver<LengthAwarePaginator<int, ModuleRuleBundle>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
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
