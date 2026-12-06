<?php

declare(strict_types=1);

namespace Domain\Sequences\Resolvers;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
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
 * @implements ResolvesRecordsContract<Sequence>
 *
 * @method static ScopedRecords<Sequence, SequenceResolver<Sequence> & RecordResolver<Sequence>, SequenceResolver<Option<Sequence>> & OptionResolver<Sequence>, SequenceResolver<Collection<int, Sequence>> & CollectionResolver<Sequence>, SequenceResolver<LengthAwarePaginator<int, Sequence>> & PaginatorResolver<Sequence>> byId(string $id)
 */
class SequenceResolver extends ModelResolver implements ResolvesRecordsContract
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
