<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Concerns;

use App\Resolvers\Sharing\ShareGatewayOperationResolver;
use App\Sharing\Models\ShareGatewayOperation;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of ShareGatewayOperationResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait ShareGatewayOperationResolverIdeSupport
{
    /**
     * @return class-string<ShareGatewayOperation>
     */
    public static function modelClass(): string
    {
        return ShareGatewayOperation::class;
    }

    /**
     * The ShareGatewayOperation of the id; a missing one is refused by name.
     *
     * @return ShareGatewayOperationResolver<ShareGatewayOperation>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ShareGatewayOperation of the id, or none.
     *
     * @return ShareGatewayOperationResolver<Option<ShareGatewayOperation>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ShareGatewayOperation of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ShareGatewayOperationResolver<Collection<int, ShareGatewayOperation>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
