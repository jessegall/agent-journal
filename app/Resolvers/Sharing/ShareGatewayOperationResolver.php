<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Sharing\Exceptions\GatewayLeaseRefused;
use App\Sharing\Models\ShareGatewayOperation;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Exception;

/**
 * The ShareGatewayOperation records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ShareGatewayOperation>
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
    public static function unfinishedClaimedByOtherThan(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->unfinished()->claimedByOtherThan($runId));
    }

    protected static function missing(string $id): Exception
    {
        return GatewayLeaseRefused::forOperation($id);
    }
}
