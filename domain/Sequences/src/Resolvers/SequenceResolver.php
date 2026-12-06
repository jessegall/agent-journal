<?php

declare(strict_types=1);

namespace Domain\Sequences\Resolvers;

use App\Resolvers\Contracts\TargetResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Domain\Sequences\Exceptions\SequenceMissing;
use Domain\Sequences\Models\Sequence;
use Domain\Sequences\Resolvers\Generated\SequenceResolverMakers;
use Exception;

/**
 * The Sequence records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in SequenceResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements TargetResolver<Sequence>
 *
 * @method SequenceResolver oneById(string $id)
 * @method SequenceResolver optionalById(string $id)
 * @method SequenceResolver manyById(string ...$ids)
 * @method SequenceResolver pageById(RecordPage $page, string ...$ids)
 */
class SequenceResolver extends ModelResolver implements TargetResolver
{
    /**
     * @use SequenceResolverMakers<T>
     */
    use SequenceResolverMakers;

    protected static function missing(string $id): Exception
    {
        return SequenceMissing::forId($id);
    }
}
