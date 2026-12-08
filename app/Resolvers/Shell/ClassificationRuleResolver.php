<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Models\Support\JournalBuilder;
use App\Resolvers\Shell\Concerns\ClassificationRuleResolverIdeSupport;
use App\Resolvers\Shell\Scopes\ClassificationRuleResolverScopes;
use App\Shell\Models\ClassificationRule;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;

/**
 * The ClassificationRule records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ClassificationRule>
 */
class ClassificationRuleResolver extends ModelResolver
{
    use ClassificationRuleResolverIdeSupport;
    use ClassificationRuleResolverScopes;

    /**
     * The active rules with their active revisions, at most this many.
     *
     * @return ScopedRecordSelection<ClassificationRule>
     */
    public static function activeWithRevision(int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->active()
            ->with('activeRevision')
            ->limit($limit));
    }
}
