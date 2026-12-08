<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Models\Support\JournalBuilder;
use App\Resolvers\Shell\Concerns\ModuleRuleBundleResolverIdeSupport;
use App\Resolvers\Shell\Scopes\ModuleRuleBundleResolverScopes;
use App\Shell\Models\ModuleRuleBundle;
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
    use ModuleRuleBundleResolverIdeSupport;
    use ModuleRuleBundleResolverScopes;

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
