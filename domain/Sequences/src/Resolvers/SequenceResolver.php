<?php

declare(strict_types=1);

namespace Domain\Sequences\Resolvers;

use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Domain\Sequences\Exceptions\SequenceMissing;
use Domain\Sequences\Models\Sequence;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Sequence records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Sequence>
 *
 * @method SequenceResolver<Sequence> one(string $id)
 * @method SequenceResolver<Option<Sequence>> option(string $id)
 * @method SequenceResolver collection(string ...$ids)
 * @method SequenceResolver paginator(RecordPage $page, string ...$ids)
 *
 * @phpstan-method SequenceResolver<Collection<int, Sequence>> collection(string ...$ids)
 * @phpstan-method SequenceResolver<LengthAwarePaginator<int, Sequence>> paginator(RecordPage $page, string ...$ids)
 */
class SequenceResolver extends ModelResolver
{
    /**
     * @return class-string<Sequence>
     */
    public static function modelClass(): string
    {
        return Sequence::class;
    }

    protected static function missing(string $id): Exception
    {
        return SequenceMissing::forId($id);
    }
}
