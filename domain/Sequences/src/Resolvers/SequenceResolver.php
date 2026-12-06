<?php

declare(strict_types=1);

namespace Domain\Sequences\Resolvers;

use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecords;
use Domain\Sequences\Exceptions\SequenceMissing;
use Domain\Sequences\Models\Sequence;
use Domain\Sequences\Resolvers\Generated\SequenceResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Sequence records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in SequenceResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<Sequence>
 *
 * @method static ScopedRecords<Sequence, SequenceResolver<Sequence> & RecordResolver<Sequence>, SequenceResolver<Option<Sequence>> & OptionResolver<Sequence>, SequenceResolver<Collection<int, Sequence>> & CollectionResolver<Sequence>, SequenceResolver<LengthAwarePaginator<int, Sequence>> & PaginatorResolver<Sequence>> byId(string $id)
 */
class SequenceResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use SequenceResolverMakers<T>
     */
    use SequenceResolverMakers;

    /**
     * The Sequence records named byId.
     *
     * @return ScopedRecords<Sequence, SequenceResolver<Sequence> & RecordResolver<Sequence>, SequenceResolver<Option<Sequence>> & OptionResolver<Sequence>, SequenceResolver<Collection<int, Sequence>> & CollectionResolver<Sequence>, SequenceResolver<LengthAwarePaginator<int, Sequence>> & PaginatorResolver<Sequence>>
     */
    protected static function scopeById(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id))
            ->refusing(SequenceMissing::forId($id));
    }
}
