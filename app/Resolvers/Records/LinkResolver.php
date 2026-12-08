<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Models\Support\JournalBuilder;
use App\Records\Models\Link;
use App\Resolvers\Records\Concerns\LinkResolverIdeSupport;
use App\Resolvers\Records\Scopes\LinkResolverScopes;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;

/**
 * The Link records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Link>
 */
class LinkResolver extends ModelResolver
{
    use LinkResolverIdeSupport;
    use LinkResolverScopes;

    /**
     * The links touching the record by its key, oldest first, at most this many.
     *
     * @return ScopedRecordSelection<Link>
     */
    public static function touchingKeyOldest(string $type, string $id, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->touchingKey($type, $id)
            ->oldestFirst()
            ->limit($limit));
    }
}
