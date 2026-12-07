<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Resolvers;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Profiles\Models\ProfileRun;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProfileRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProfileRun>
 *
 * @method ProfileRunResolver one(string $id)
 * @method ProfileRunResolver option(string $id)
 * @method ProfileRunResolver collection(string ...$ids)
 * @method ProfileRunResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection<ProfileRun> withIdAndResults(string $id)
 */
class ProfileRunResolver extends ModelResolver
{
    /**
     * @return class-string<ProfileRun>
     */
    public static function modelClass(): string
    {
        return ProfileRun::class;
    }

    /**
     * The profile run with its results.
     *
     * @return ScopedRecordSelection<ProfileRun>
     */
    protected static function scopeWithIdAndResults(string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withResults()->whereKey($id));
    }
}
