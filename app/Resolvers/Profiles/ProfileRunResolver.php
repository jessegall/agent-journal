<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Profiles\Models\ProfileRun;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Profiles\Generated\ProfileRunResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecords;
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
 * @implements SubjectResolver<ProfileRun>
 *
 * @method static ProfileRunResolver<ProfileRun> & RecordResolver<ProfileRun> oneById(string $id)
 * @method static ProfileRunResolver<Option<ProfileRun>> & OptionResolver<ProfileRun> optionalById(string $id)
 * @method static ProfileRunResolver<Collection<int, ProfileRun>> & CollectionResolver<ProfileRun> manyById(string ...$ids)
 * @method static ProfileRunResolver<LengthAwarePaginator<int, ProfileRun>> & PaginatorResolver<ProfileRun> pageById(RecordPage $page, string ...$ids)
 * @method static ProfileRunResolver<ProfileRun> lockedForStep(string $runId)
 * @method static ScopedRecords<ProfileRun, ProfileRunResolver<ProfileRun> & RecordResolver<ProfileRun>, ProfileRunResolver<Option<ProfileRun>> & OptionResolver<ProfileRun>, ProfileRunResolver<Collection<int, ProfileRun>> & CollectionResolver<ProfileRun>, ProfileRunResolver<LengthAwarePaginator<int, ProfileRun>> & PaginatorResolver<ProfileRun>> withIdAndResults(string $id)
 */
class ProfileRunResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ProfileRunResolverMakers<T>
     */
    use ProfileRunResolverMakers;

    /**
     * The profile run with this id, locked for its next step.
     *
     * @return ProfileRunResolver<ProfileRun>
     */
    protected static function scopeLockedForStep(string $runId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLockedForStep($query, $runId));
    }

    /**
     * @param  JournalBuilder<ProfileRun>  $query
     */
    private static function readLockedForStep(JournalBuilder $query, string $runId): ProfileRun
    {
        return $query->locked()->acrossActors()->whereKey($runId)->firstOrFail();
    }

    /**
     * The profile run with its results.
     *
     * @return ScopedRecords<ProfileRun, ProfileRunResolver<ProfileRun> & RecordResolver<ProfileRun>, ProfileRunResolver<Option<ProfileRun>> & OptionResolver<ProfileRun>, ProfileRunResolver<Collection<int, ProfileRun>> & CollectionResolver<ProfileRun>, ProfileRunResolver<LengthAwarePaginator<int, ProfileRun>> & PaginatorResolver<ProfileRun>>
     */
    protected static function scopeWithIdAndResults(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withResults()->whereKey($id));
    }
}
