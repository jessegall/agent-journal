<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Concerns;

use App\Resolvers\Sharing\ShareInstallationResolver;
use App\Sharing\Models\ShareInstallation;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of ShareInstallationResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait ShareInstallationResolverIdeSupport
{
    /**
     * @return class-string<ShareInstallation>
     */
    public static function modelClass(): string
    {
        return ShareInstallation::class;
    }

    /**
     * The ShareInstallation of the id; a missing one is refused by name.
     *
     * @return ShareInstallationResolver<ShareInstallation>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ShareInstallation of the id, or none.
     *
     * @return ShareInstallationResolver<Option<ShareInstallation>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ShareInstallation of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ShareInstallationResolver<Collection<int, ShareInstallation>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
