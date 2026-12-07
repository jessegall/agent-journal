<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Sharing\Exceptions\GatewayLeaseRefused;
use App\Sharing\Models\ShareGatewayOperation;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ShareGatewayOperation records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ShareGatewayOperation>
 *
 * @method ShareGatewayOperationResolver<ShareGatewayOperation> one(string $id)
 * @method ShareGatewayOperationResolver<Option<ShareGatewayOperation>> option(string $id)
 * @method ShareGatewayOperationResolver collection(string ...$ids)
 * @method ShareGatewayOperationResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection unfinishedClaimedByOtherThan(string $runId)
 *
 * @phpstan-method ShareGatewayOperationResolver<Collection<int, ShareGatewayOperation>> collection(string ...$ids)
 * @phpstan-method ShareGatewayOperationResolver<LengthAwarePaginator<int, ShareGatewayOperation>> paginator(RecordPage $page, string ...$ids)
 */
class ShareGatewayOperationResolver extends ModelResolver
{
    /**
     * @return class-string<ShareGatewayOperation>
     */
    public static function modelClass(): string
    {
        return ShareGatewayOperation::class;
    }

    /**
     * The unfinished operations another run holds, locked for a change.
     *
     * @return ScopedRecordSelection<ShareGatewayOperation>
     */
    protected static function scopeUnfinishedClaimedByOtherThan(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->unfinished()->claimedByOtherThan($runId));
    }

    protected static function missing(string $id): Exception
    {
        return GatewayLeaseRefused::forOperation($id);
    }
}
