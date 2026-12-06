<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\ReaderProof;
use App\Resolvers\Contracts\TargetResolver;
use App\Resolvers\Processes\Generated\ReaderProofResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements TargetResolver<ReaderProof>
 *
 * @method ReaderProofResolver oneById(string $id)
 * @method ReaderProofResolver optionalById(string $id)
 * @method ReaderProofResolver manyById(string ...$ids)
 * @method ReaderProofResolver pageById(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forReaderRevisionWithId(string $revisionId, string $proofId)
 */
class ReaderProofResolver extends ModelResolver implements TargetResolver
{
    /**
     * @use ReaderProofResolverMakers<T>
     */
    use ReaderProofResolverMakers;

    /**
     * The reader revision's proof with this id.
     *
     * @return ScopedRecordSelection<ReaderProof, ReaderProofResolver<ReaderProof> & RecordResolver<ReaderProof>, ReaderProofResolver<Option<ReaderProof>> & OptionResolver<ReaderProof>, ReaderProofResolver<Collection<int, ReaderProof>> & CollectionResolver<ReaderProof>, ReaderProofResolver<LengthAwarePaginator<int, ReaderProof>> & PaginatorResolver<ReaderProof>>
     */
    protected static function scopeForReaderRevisionWithId(string $revisionId, string $proofId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofReaderRevision($revisionId)->whereKey($proofId));
    }
}
