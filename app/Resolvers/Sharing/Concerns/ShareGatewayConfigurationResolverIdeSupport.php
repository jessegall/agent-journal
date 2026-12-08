<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Concerns;

use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of ShareGatewayConfigurationResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait ShareGatewayConfigurationResolverIdeSupport
{
    /**
     * @return class-string<ShareGatewayConfiguration>
     */
    public static function modelClass(): string
    {
        return ShareGatewayConfiguration::class;
    }

    /**
     * The ShareGatewayConfiguration of the id; a missing one is refused by name.
     *
     * @return ShareGatewayConfigurationResolver<ShareGatewayConfiguration>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ShareGatewayConfiguration of the id, or none.
     *
     * @return ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ShareGatewayConfiguration of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
