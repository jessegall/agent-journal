<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Sharing;

use App\Deprecated\Sharing\Exceptions\GatewayLeaseRefused;
use App\Deprecated\Sharing\Models\ShareGatewayOperation;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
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
 * Written by php tools/refactor resolver-methods:
 *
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
 *
 * @deprecated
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
     * The record of the id; a missing one is refused by name.
     *
     * @return ShareGatewayOperationResolver<ShareGatewayOperation>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return ShareGatewayOperationResolver<Option<ShareGatewayOperation>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ShareGatewayOperationResolver<Collection<int, ShareGatewayOperation>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ShareGatewayOperationResolver<LengthAwarePaginator<int, ShareGatewayOperation>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }

    /**
     * The refusal of an id no ShareGatewayOperation has.
     */
    protected static function missing(string $id): Exception
    {
        return GatewayLeaseRefused::forOperation($id);
    }
}
