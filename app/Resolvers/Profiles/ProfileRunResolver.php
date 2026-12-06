<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Profiles\Models\ProfileRun;
use App\Resolvers\Contracts\TargetResolver;
use App\Resolvers\Profiles\Generated\ProfileRunResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProfileRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ProfileRunResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements TargetResolver<ProfileRun>
 *
 * @method ProfileRunResolver oneById(string $id)
 * @method ProfileRunResolver optionalById(string $id)
 * @method ProfileRunResolver manyById(string ...$ids)
 * @method ProfileRunResolver pageById(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection withIdAndResults(string $id)
 */
class ProfileRunResolver extends ModelResolver implements TargetResolver
{
    /**
     * @use ProfileRunResolverMakers<T>
     */
    use ProfileRunResolverMakers;

    /**
     * The profile run with its results.
     *
     * @return ScopedRecordSelection<ProfileRun, ProfileRunResolver<ProfileRun> & RecordResolver<ProfileRun>, ProfileRunResolver<Option<ProfileRun>> & OptionResolver<ProfileRun>, ProfileRunResolver<Collection<int, ProfileRun>> & CollectionResolver<ProfileRun>, ProfileRunResolver<LengthAwarePaginator<int, ProfileRun>> & PaginatorResolver<ProfileRun>>
     */
    protected static function scopeWithIdAndResults(string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withResults()->whereKey($id));
    }
}
