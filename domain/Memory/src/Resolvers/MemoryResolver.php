<?php

declare(strict_types=1);

namespace Domain\Memory\Resolvers;

use App\Records\Exceptions\RecordUnavailable;
use App\Support\Resolver\ModelResolver;
use Domain\Memory\Models\Memory;
use Domain\Memory\Resolvers\Concerns\MemoryResolverIdeSupport;
use Domain\Memory\Resolvers\Scopes\MemoryResolverScopes;
use Exception;

/**
 * The Memory records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Memory>
 */
class MemoryResolver extends ModelResolver
{
    use MemoryResolverIdeSupport;
    use MemoryResolverScopes;

    /**
     * A memory that is not there, or not the caller's, is unavailable.
     */
    protected static function missing(string $id): Exception
    {
        return RecordUnavailable::forModel(Memory::class, $id);
    }
}
