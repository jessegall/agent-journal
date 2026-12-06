<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\ReaderRevision;
use App\Resolvers\Contracts\TargetResolver;
use App\Resolvers\Processes\Generated\ReaderRevisionResolverMakers;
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
 * The ReaderRevision records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ReaderRevisionResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements TargetResolver<ReaderRevision>
 *
 * @method ReaderRevisionResolver oneById(string $id)
 * @method ReaderRevisionResolver optionalById(string $id)
 * @method ReaderRevisionResolver manyById(string ...$ids)
 * @method ReaderRevisionResolver pageById(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forShellRequest(string $requestId, int $limit)
 * @method ScopedRecordSelection forShellRequestWithId(string $requestId, string $readerId)
 */
class ReaderRevisionResolver extends ModelResolver implements TargetResolver
{
    /**
     * @use ReaderRevisionResolverMakers<T>
     */
    use ReaderRevisionResolverMakers;

    /**
     * The request's reader revisions, at most the limit.
     *
     * @return ScopedRecordSelection<ReaderRevision, ReaderRevisionResolver<ReaderRevision> & RecordResolver<ReaderRevision>, ReaderRevisionResolver<Option<ReaderRevision>> & OptionResolver<ReaderRevision>, ReaderRevisionResolver<Collection<int, ReaderRevision>> & CollectionResolver<ReaderRevision>, ReaderRevisionResolver<LengthAwarePaginator<int, ReaderRevision>> & PaginatorResolver<ReaderRevision>>
     */
    protected static function scopeForShellRequest(string $requestId, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofShellRequest($requestId)->limit($limit));
    }

    /**
     * The request's reader revision with this id.
     *
     * @return ScopedRecordSelection<ReaderRevision, ReaderRevisionResolver<ReaderRevision> & RecordResolver<ReaderRevision>, ReaderRevisionResolver<Option<ReaderRevision>> & OptionResolver<ReaderRevision>, ReaderRevisionResolver<Collection<int, ReaderRevision>> & CollectionResolver<ReaderRevision>, ReaderRevisionResolver<LengthAwarePaginator<int, ReaderRevision>> & PaginatorResolver<ReaderRevision>>
     */
    protected static function scopeForShellRequestWithId(string $requestId, string $readerId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofShellRequest($requestId)->whereKey($readerId));
    }
}
