<?php

declare(strict_types=1);

namespace App\Resolvers\Setups;

use App\Models\Support\JournalBuilder;
use App\Resolvers\Setups\Scopes\SetupRunResolverScopes;
use App\Setups\Models\SetupRun;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SetupRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SetupRun>
 */
class SetupRunResolver extends ModelResolver
{
    use SetupRunResolverScopes;

    /**
     * @return class-string<SetupRun>
     */
    public static function modelClass(): string
    {
        return SetupRun::class;
    }

    /**
     * The SetupRun of the id; a missing one is refused by name.
     *
     * @return SetupRunResolver<SetupRun>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The SetupRun of the id, or none.
     *
     * @return SetupRunResolver<Option<SetupRun>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every SetupRun of the ids, in key order; a missing one is refused by name.
     *
     * @return SetupRunResolver<Collection<int, SetupRun>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The acting owner's run.
     *
     * @return SetupRunResolver<SetupRun>
     */
    public static function ownedWithId(string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readOwnedWithId($query, $id));
    }

    /**
     * @param  JournalBuilder<SetupRun>  $query
     */
    private static function readOwnedWithId(JournalBuilder $query, string $id): SetupRun
    {
        return $query->whereKey($id)->firstOrFail();
    }
}
