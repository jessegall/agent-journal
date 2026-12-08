<?php

declare(strict_types=1);

namespace Domain\Sequences\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Sequences\Exceptions\SequenceMissing;
use Domain\Sequences\Models\Sequence;
use Domain\Sequences\Resolvers\Concerns\SequenceResolverIdeSupport;
use Domain\Sequences\Resolvers\Scopes\SequenceResolverScopes;
use Exception;

/**
 * The Sequence records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Sequence>
 */
class SequenceResolver extends ModelResolver
{
    use SequenceResolverIdeSupport;
    use SequenceResolverScopes;

    protected static function missing(string $id): Exception
    {
        return SequenceMissing::forId($id);
    }
}
