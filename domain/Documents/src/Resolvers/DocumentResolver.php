<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\Concerns\DocumentResolverIdeSupport;
use Domain\Documents\Resolvers\Scopes\DocumentResolverScopes;

/**
 * The Document records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Document>
 */
class DocumentResolver extends ModelResolver
{
    use DocumentResolverIdeSupport;
    use DocumentResolverScopes;

    /**
     * Whether the document with this id is shared and published.
     *
     * @return DocumentResolver<bool>
     */
    public static function isSharedPublished(string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsSharedPublished($query, $id));
    }

    /**
     * @param  JournalBuilder<Document>  $query
     */
    private static function readIsSharedPublished(JournalBuilder $query, string $id): bool
    {
        return $query->sharedPublished()->whereKey($id)->exists();
    }

    /**
     * The documents published and shared with the caller.
     */
    public function sharedPublished(): static
    {
        return $this->within(self::scopeSharedPublished());
    }
}
