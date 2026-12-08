<?php

declare(strict_types=1);

namespace App\Resolvers\Bus;

use App\Bus\Routines\Models\RoutineCommandReceipt;
use App\Resolvers\Bus\Scopes\RoutineCommandReceiptResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * @template T = mixed
 *
 * @extends ModelResolver<T, RoutineCommandReceipt>
 */
class RoutineCommandReceiptResolver extends ModelResolver
{
    use RoutineCommandReceiptResolverScopes;

    /**
     * @return class-string<RoutineCommandReceipt>
     */
    public static function modelClass(): string
    {
        return RoutineCommandReceipt::class;
    }

    /**
     * The RoutineCommandReceipt of the id; a missing one is refused by name.
     *
     * @return RoutineCommandReceiptResolver<RoutineCommandReceipt>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The RoutineCommandReceipt of the id, or none.
     *
     * @return RoutineCommandReceiptResolver<Option<RoutineCommandReceipt>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every RoutineCommandReceipt of the ids, in key order; a missing one is refused by name.
     *
     * @return RoutineCommandReceiptResolver<Collection<int, RoutineCommandReceipt>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
