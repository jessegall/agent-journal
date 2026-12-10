<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Records;

use App\Deprecated\Records\Models\PendingFactDelivery;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The PendingFactDelivery records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, PendingFactDelivery>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method PendingFactDeliveryResolver<T> byId(string $id)
 * @method PendingFactDeliveryResolver<T> byIds(list<string> $ids)
 * @method PendingFactDeliveryResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method PendingFactDeliveryResolver<T> ignoringMissing()
 * @method PendingFactDeliveryResolver<T> dueBatch(int $limit)
 *
 * @deprecated
 */
class PendingFactDeliveryResolver extends ModelResolver
{
    /**
     * @return class-string<PendingFactDelivery>
     */
    public static function modelClass(): string
    {
        return PendingFactDelivery::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return PendingFactDeliveryResolver<PendingFactDelivery>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return PendingFactDeliveryResolver<Option<PendingFactDelivery>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return PendingFactDeliveryResolver<Collection<int, PendingFactDelivery>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return PendingFactDeliveryResolver<LengthAwarePaginator<int, PendingFactDelivery>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
