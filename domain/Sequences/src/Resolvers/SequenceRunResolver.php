<?php

declare(strict_types=1);

namespace Domain\Sequences\Resolvers;

use App\Actors\ActorReference;
use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\ActorScope;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Sequences\Exceptions\SequenceRunMissing;
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Resolvers\Generated\SequenceRunResolverMakers;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SequenceRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in SequenceRunResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<SequenceRun>
 *
 * @method static SequenceRunResolver<SequenceRun> & RecordResolver<SequenceRun> oneById(string $id)
 * @method static SequenceRunResolver<Option<SequenceRun>> & OptionResolver<SequenceRun> optionalById(string $id)
 * @method static SequenceRunResolver<Collection<int, SequenceRun>> & CollectionResolver<SequenceRun> manyById(string ...$ids)
 * @method static SequenceRunResolver<LengthAwarePaginator<int, SequenceRun>> & PaginatorResolver<SequenceRun> pageById(RecordPage $page, string ...$ids)
 * @method static SequenceRunResolver<SequenceRun> & RecordResolver<SequenceRun> numbered(int $number)
 * @method static SequenceRunResolver<SequenceRun> & RecordResolver<SequenceRun> followedBy(ActorReference $follower, string $runId)
 * @method static SequenceRunResolver<SequenceRun> lockedById(string $id)
 * @method static ScopedRecordSelection<SequenceRun, SequenceRunResolver<SequenceRun> & RecordResolver<SequenceRun>, SequenceRunResolver<Option<SequenceRun>> & OptionResolver<SequenceRun>, SequenceRunResolver<Collection<int, SequenceRun>> & CollectionResolver<SequenceRun>, SequenceRunResolver<LengthAwarePaginator<int, SequenceRun>> & PaginatorResolver<SequenceRun>> forAnyoneWithId(string $id)
 * @method static ScopedRecordSelection<SequenceRun, SequenceRunResolver<SequenceRun> & RecordResolver<SequenceRun>, SequenceRunResolver<Option<SequenceRun>> & OptionResolver<SequenceRun>, SequenceRunResolver<Collection<int, SequenceRun>> & CollectionResolver<SequenceRun>, SequenceRunResolver<LengthAwarePaginator<int, SequenceRun>> & PaginatorResolver<SequenceRun>> forAnyoneAmong(list<string> $ids)
 */
class SequenceRunResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use SequenceRunResolverMakers<T>
     */
    use SequenceRunResolverMakers;

    /**
     * The run of this number among those the caller may read.
     *
     * @return SequenceRunResolver<SequenceRun> & RecordResolver<SequenceRun>
     */
    protected static function scopeNumbered(int $number): SequenceRunResolver&RecordResolver
    {
        return self::makeRecord(static fn (JournalBuilder $query) => $query->forActor()->numberedInJournal($number)
            ->firstOr(SequenceRunMissing::throwing()->forNumber($number)));
    }

    /**
     * The journal's own read of a run the actor follows, outside that actor's requests.
     *
     * @return SequenceRunResolver<SequenceRun> & RecordResolver<SequenceRun>
     */
    protected static function scopeFollowedBy(ActorReference $follower, string $runId): SequenceRunResolver&RecordResolver
    {
        return self::makeRecord(static fn (JournalBuilder $query) => $query->ownedBy($follower)
            ->findOr($runId, SequenceRunMissing::throwing()->forId($runId)));
    }

    protected static function missing(string $id): Exception
    {
        return SequenceRunMissing::forId($id);
    }

    /**
     * The run locked for a change that must happen once, among the actor's own runs or the runs nobody follows yet:
     * a run belongs to no actor until it is started, so its start may also take a run nobody follows.
     *
     * @return SequenceRunResolver<SequenceRun>
     */
    protected static function scopeLockedById(string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readLockedById($query, $id));
    }

    /**
     * @param  JournalBuilder<SequenceRun>  $query
     *
     * @throws SequenceRunMissing
     */
    private static function readLockedById(JournalBuilder $query, string $id): SequenceRun
    {
        $unassigned = $query->clone()->locked()->withoutGlobalScope(ActorScope::class)->whereNull('actor_id')->whereKey($id);
        $missing = SequenceRunMissing::throwing()->forId($id);

        return $query->clone()->locked()->forActor()->whereKey($id)->firstOr(static fn () => $unassigned->firstOr($missing));
    }

    /**
     * The run with this id, whoever follows it.
     *
     * @return ScopedRecordSelection<SequenceRun, SequenceRunResolver<SequenceRun> & RecordResolver<SequenceRun>, SequenceRunResolver<Option<SequenceRun>> & OptionResolver<SequenceRun>, SequenceRunResolver<Collection<int, SequenceRun>> & CollectionResolver<SequenceRun>, SequenceRunResolver<LengthAwarePaginator<int, SequenceRun>> & PaginatorResolver<SequenceRun>>
     */
    protected static function scopeForAnyoneWithId(string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()->whereKey($id));
    }

    /**
     * The runs among these, whoever follows them.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<SequenceRun, SequenceRunResolver<SequenceRun> & RecordResolver<SequenceRun>, SequenceRunResolver<Option<SequenceRun>> & OptionResolver<SequenceRun>, SequenceRunResolver<Collection<int, SequenceRun>> & CollectionResolver<SequenceRun>, SequenceRunResolver<LengthAwarePaginator<int, SequenceRun>> & PaginatorResolver<SequenceRun>>
     */
    protected static function scopeForAnyoneAmong(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()->whereKey($ids));
    }
}
