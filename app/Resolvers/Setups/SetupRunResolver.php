<?php

declare(strict_types=1);

namespace App\Resolvers\Setups;

use App\Setups\Models\SetupRun;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;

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
    /**
     * @return class-string<SetupRun>
     */
    public static function modelClass(): string
    {
        return SetupRun::class;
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
