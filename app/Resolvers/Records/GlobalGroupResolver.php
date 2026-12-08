<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\GlobalGroup;
use App\Resolvers\Records\Concerns\GlobalGroupResolverIdeSupport;
use App\Resolvers\Records\Scopes\GlobalGroupResolverScopes;
use App\Support\Resolver\ModelResolver;

/**
 * The GlobalGroup records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, GlobalGroup>
 */
class GlobalGroupResolver extends ModelResolver
{
    use GlobalGroupResolverIdeSupport;
    use GlobalGroupResolverScopes;

    /**
     * The journal's own group.
     */
    public function journal(): static
    {
        return $this->within(self::scopeJournal());
    }
}
