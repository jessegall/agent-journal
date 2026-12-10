<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Resolvers\Sharing\Concerns\ShareGatewayOperationResolverIdeSupport;
use App\Resolvers\Sharing\Scopes\ShareGatewayOperationResolverScopes;
use App\Sharing\Exceptions\GatewayLeaseRefused;
use App\Sharing\Models\ShareGatewayOperation;
use App\Support\Resolver\ModelResolver;
use Exception;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use Carbon\CarbonImmutable;

/**
 * The ShareGatewayOperation records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ShareGatewayOperation>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static ShareGatewayOperationResolver<ShareGatewayOperation> one(string $id)
 * @method static ShareGatewayOperationResolver<Option<ShareGatewayOperation>> option(string $id)
 * @method static ShareGatewayOperationResolver<Collection<int, ShareGatewayOperation>> collection(string|iterable ...$ids)
 * @method ShareGatewayOperationResolver<T> byId(string $id)
 * @method ShareGatewayOperationResolver<T> byIds(list<string> $ids)
 * @method ShareGatewayOperationResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ShareGatewayOperationResolver<T> ignoringMissing()
 * @method ShareGatewayOperationResolver<T> nextClaimable()
 * @method ShareGatewayOperationResolver<T> unfinished()
 * @method ShareGatewayOperationResolver<T> claimedByOtherThan(string $runId)
 * @method ShareGatewayOperationResolver<T> oldestFirst()
 * @method ShareGatewayOperationResolver<T> newestFirst()
 * @method ShareGatewayOperationResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ShareGatewayOperationResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ShareGatewayOperationResolver<T> updatedSince(CarbonImmutable $moment)
 * @method ShareGatewayOperationResolver<T> ofShareGatewayConfiguration(string $shareGatewayConfigurationId)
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
    protected static function missing(string $id): Exception
    {
        return GatewayLeaseRefused::forOperation($id);
    }
}
