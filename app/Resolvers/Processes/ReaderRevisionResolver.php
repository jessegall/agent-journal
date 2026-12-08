<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\ReaderRevision;
use App\Resolvers\Processes\Scopes\ReaderRevisionResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ReaderRevision records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ReaderRevision>
 */
class ReaderRevisionResolver extends ModelResolver
{
    use ReaderRevisionResolverScopes;

    /**
     * @return class-string<ReaderRevision>
     */
    public static function modelClass(): string
    {
        return ReaderRevision::class;
    }

    /**
     * The ReaderRevision of the id; a missing one is refused by name.
     *
     * @return ReaderRevisionResolver<ReaderRevision>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ReaderRevision of the id, or none.
     *
     * @return ReaderRevisionResolver<Option<ReaderRevision>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ReaderRevision of the ids, in key order; a missing one is refused by name.
     *
     * @return ReaderRevisionResolver<Collection<int, ReaderRevision>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
