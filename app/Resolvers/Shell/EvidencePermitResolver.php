<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Resolvers\Contracts\TargetResolver;
use App\Resolvers\Shell\Generated\EvidencePermitResolverMakers;
use App\Shell\Models\EvidencePermit;
use App\Shell\Models\ShellRequest;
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
 * The EvidencePermit records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in EvidencePermitResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements TargetResolver<EvidencePermit>
 *
 * @method EvidencePermitResolver oneById(string $id)
 * @method EvidencePermitResolver optionalById(string $id)
 * @method EvidencePermitResolver manyById(string ...$ids)
 * @method EvidencePermitResolver pageById(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forRequestWithId(string $permitId, string $requestId)
 * @method ScopedRecordSelection newestConsumedSampling(ShellRequest $request)
 */
class EvidencePermitResolver extends ModelResolver implements TargetResolver
{
    /**
     * @use EvidencePermitResolverMakers<T>
     */
    use EvidencePermitResolverMakers;

    /**
     * The request's permit with this id.
     *
     * @return ScopedRecordSelection<EvidencePermit, EvidencePermitResolver<EvidencePermit> & RecordResolver<EvidencePermit>, EvidencePermitResolver<Option<EvidencePermit>> & OptionResolver<EvidencePermit>, EvidencePermitResolver<Collection<int, EvidencePermit>> & CollectionResolver<EvidencePermit>, EvidencePermitResolver<LengthAwarePaginator<int, EvidencePermit>> & PaginatorResolver<EvidencePermit>>
     */
    protected static function scopeForRequestWithId(string $permitId, string $requestId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($permitId)->ofShellRequest($requestId));
    }

    /**
     * The request's sampling permits, the newest consumed first.
     *
     * @return ScopedRecordSelection<EvidencePermit, EvidencePermitResolver<EvidencePermit> & RecordResolver<EvidencePermit>, EvidencePermitResolver<Option<EvidencePermit>> & OptionResolver<EvidencePermit>, EvidencePermitResolver<Collection<int, EvidencePermit>> & CollectionResolver<EvidencePermit>, EvidencePermitResolver<LengthAwarePaginator<int, EvidencePermit>> & PaginatorResolver<EvidencePermit>>
     */
    protected static function scopeNewestConsumedSampling(ShellRequest $request): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->sampling($request)->newestConsumedFirst());
    }
}
