<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Actors\ActorReference;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Shell\Generated\EvidenceReadResolverMakers;
use App\Shell\Models\EvidenceRead;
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
 * The EvidenceRead records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in EvidenceReadResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<EvidenceRead>
 *
 * @method static EvidenceReadResolver<EvidenceRead> & RecordResolver<EvidenceRead> oneById(string $id)
 * @method static EvidenceReadResolver<Option<EvidenceRead>> & OptionResolver<EvidenceRead> optionalById(string $id)
 * @method static EvidenceReadResolver<Collection<int, EvidenceRead>> & CollectionResolver<EvidenceRead> manyById(string ...$ids)
 * @method static EvidenceReadResolver<LengthAwarePaginator<int, EvidenceRead>> & PaginatorResolver<EvidenceRead> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<EvidenceRead, EvidenceReadResolver<EvidenceRead> & RecordResolver<EvidenceRead>, EvidenceReadResolver<Option<EvidenceRead>> & OptionResolver<EvidenceRead>, EvidenceReadResolver<Collection<int, EvidenceRead>> & CollectionResolver<EvidenceRead>, EvidenceReadResolver<LengthAwarePaginator<int, EvidenceRead>> & PaginatorResolver<EvidenceRead>> forRunReadBy(ProcessRun $run, ActorReference $reader, int $limit)
 */
class EvidenceReadResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use EvidenceReadResolverMakers<T>
     */
    use EvidenceReadResolverMakers;

    /**
     * What the reader read of the run, at most this many.
     *
     * @return ScopedRecordSelection<EvidenceRead, EvidenceReadResolver<EvidenceRead> & RecordResolver<EvidenceRead>, EvidenceReadResolver<Option<EvidenceRead>> & OptionResolver<EvidenceRead>, EvidenceReadResolver<Collection<int, EvidenceRead>> & CollectionResolver<EvidenceRead>, EvidenceReadResolver<LengthAwarePaginator<int, EvidenceRead>> & PaginatorResolver<EvidenceRead>>
     */
    protected static function scopeForRunReadBy(ProcessRun $run, ActorReference $reader, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRunReadBy($run, $reader)->limit($limit));
    }
}
