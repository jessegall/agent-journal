<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Actors\ActorReference;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Shell\Generated\EvidenceReadResolverMakers;
use App\Shell\Models\EvidenceRead;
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
 * The EvidenceRead records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in EvidenceReadResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<EvidenceRead>
 *
 * @method static ScopedRecords<EvidenceRead, EvidenceReadResolver<EvidenceRead> & RecordResolver<EvidenceRead>, EvidenceReadResolver<Option<EvidenceRead>> & OptionResolver<EvidenceRead>, EvidenceReadResolver<Collection<int, EvidenceRead>> & CollectionResolver<EvidenceRead>, EvidenceReadResolver<LengthAwarePaginator<int, EvidenceRead>> & PaginatorResolver<EvidenceRead>> ofRunReadBy(ProcessRun $run, ActorReference $reader, int $limit)
 */
class EvidenceReadResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use EvidenceReadResolverMakers<T>
     */
    use EvidenceReadResolverMakers;

    /**
     * What the reader read of the run, at most this many.
     *
     * @return ScopedRecords<EvidenceRead, EvidenceReadResolver<EvidenceRead> & RecordResolver<EvidenceRead>, EvidenceReadResolver<Option<EvidenceRead>> & OptionResolver<EvidenceRead>, EvidenceReadResolver<Collection<int, EvidenceRead>> & CollectionResolver<EvidenceRead>, EvidenceReadResolver<LengthAwarePaginator<int, EvidenceRead>> & PaginatorResolver<EvidenceRead>>
     */
    protected static function scopeOfRunReadBy(ProcessRun $run, ActorReference $reader, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRunReadBy($run, $reader)->limit($limit));
    }
}
