<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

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
     * The documents published and shared with the caller.
     */
    public function sharedPublished(): static
    {
        return $this->within(self::scopeSharedPublished());
    }
}
