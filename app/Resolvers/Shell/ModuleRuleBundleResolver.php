<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Models\Support\JournalBuilder;
use App\Resolvers\Shell\Scopes\ModuleRuleBundleResolverScopes;
use App\Shell\Models\ModuleRuleBundle;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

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
    use ModuleRuleBundleResolverScopes;

    /**
     * @return class-string<ModuleRuleBundle>
     */
    public static function modelClass(): string
    {
        return ModuleRuleBundle::class;
    }

    /**
     * The ModuleRuleBundle of the id; a missing one is refused by name.
     *
     * @return ModuleRuleBundleResolver<ModuleRuleBundle>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ModuleRuleBundle of the id, or none.
     *
     * @return ModuleRuleBundleResolver<Option<ModuleRuleBundle>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ModuleRuleBundle of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ModuleRuleBundleResolver<Collection<int, ModuleRuleBundle>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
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
