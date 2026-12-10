<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\PendingFactDelivery;
use App\Resolvers\Records\Concerns\PendingFactDeliveryResolverIdeSupport;
use App\Resolvers\Records\Scopes\PendingFactDeliveryResolverScopes;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;

/**
 * The PendingFactDelivery records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, PendingFactDelivery>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static PendingFactDeliveryResolver<PendingFactDelivery> one(string $id)
 * @method static PendingFactDeliveryResolver<Option<PendingFactDelivery>> option(string $id)
 * @method static PendingFactDeliveryResolver<Collection<int, PendingFactDelivery>> collection(string|iterable ...$ids)
 * @method PendingFactDeliveryResolver<T> byId(string $id)
 * @method PendingFactDeliveryResolver<T> byIds(list<string> $ids)
 * @method PendingFactDeliveryResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method PendingFactDeliveryResolver<T> ignoringMissing()
 * @method PendingFactDeliveryResolver<T> dueBatch(int $limit)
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
}
