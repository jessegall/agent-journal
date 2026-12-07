<?php

declare(strict_types=1);

namespace App\Resolvers\Setups;

use App\Setups\Models\SetupRun;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SetupRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SetupRun>
 *
 * @method SetupRunResolver<SetupRun> one(string $id)
 * @method SetupRunResolver<Option<SetupRun>> option(string $id)
 * @method SetupRunResolver collection(string ...$ids)
 * @method SetupRunResolver paginator(RecordPage $page, string ...$ids)
 * @method SetupRunResolver<SetupRun> ownedWithId(string $id)
 *
 * @phpstan-method SetupRunResolver<Collection<int, SetupRun>> collection(string ...$ids)
 * @phpstan-method SetupRunResolver<LengthAwarePaginator<int, SetupRun>> paginator(RecordPage $page, string ...$ids)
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
    protected static function scopeOwnedWithId(string $id): self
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
