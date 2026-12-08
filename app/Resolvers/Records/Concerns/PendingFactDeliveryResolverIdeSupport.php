<?php

declare(strict_types=1);

namespace App\Resolvers\Records\Concerns;

use App\Records\Models\PendingFactDelivery;
use App\Resolvers\Records\PendingFactDeliveryResolver;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of PendingFactDeliveryResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait PendingFactDeliveryResolverIdeSupport
{
    /**
     * @return class-string<PendingFactDelivery>
     */
    public static function modelClass(): string
    {
        return PendingFactDelivery::class;
    }

    /**
     * The PendingFactDelivery of the id; a missing one is refused by name.
     *
     * @return PendingFactDeliveryResolver<PendingFactDelivery>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The PendingFactDelivery of the id, or none.
     *
     * @return PendingFactDeliveryResolver<Option<PendingFactDelivery>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every PendingFactDelivery of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return PendingFactDeliveryResolver<Collection<int, PendingFactDelivery>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
