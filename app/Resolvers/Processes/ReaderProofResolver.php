<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\ReaderProof;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Processes\Generated\ReaderProofResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ReaderProof records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ReaderProofResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ReaderProof>
 *
 * @method static ScopedRecords<ReaderProof, ReaderProofResolver<ReaderProof> & RecordResolver<ReaderProof>, ReaderProofResolver<Option<ReaderProof>> & OptionResolver<ReaderProof>, ReaderProofResolver<Collection<int, ReaderProof>> & CollectionResolver<ReaderProof>, ReaderProofResolver<LengthAwarePaginator<int, ReaderProof>> & PaginatorResolver<ReaderProof>> ofReaderRevisionWithId(string $readerRevisionId, string $proofId)
 */
class ReaderProofResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ReaderProofResolverMakers<T>
     */
    use ReaderProofResolverMakers;

    /**
     * The reader revision's proof with this id.
     *
     * @return ScopedRecords<ReaderProof, ReaderProofResolver<ReaderProof> & RecordResolver<ReaderProof>, ReaderProofResolver<Option<ReaderProof>> & OptionResolver<ReaderProof>, ReaderProofResolver<Collection<int, ReaderProof>> & CollectionResolver<ReaderProof>, ReaderProofResolver<LengthAwarePaginator<int, ReaderProof>> & PaginatorResolver<ReaderProof>>
     */
    protected static function scopeOfReaderRevisionWithId(string $readerRevisionId, string $proofId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofReaderRevision($readerRevisionId)->whereKey($proofId));
    }
}
