<?php

declare(strict_types=1);

namespace Domain\Sequences\Resolvers;

use App\Actors\ActorReference;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\ActorScope;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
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
 * @implements ResolvesRecordsContract<SequenceRun>
 *
 * @method static ScopedRecords<SequenceRun, SequenceRunResolver<SequenceRun> & RecordResolver<SequenceRun>, SequenceRunResolver<Option<SequenceRun>> & OptionResolver<SequenceRun>, SequenceRunResolver<Collection<int, SequenceRun>> & CollectionResolver<SequenceRun>, SequenceRunResolver<LengthAwarePaginator<int, SequenceRun>> & PaginatorResolver<SequenceRun>> forAnyActor(string $id)
 * @method static ScopedRecords<SequenceRun, SequenceRunResolver<SequenceRun> & RecordResolver<SequenceRun>, SequenceRunResolver<Option<SequenceRun>> & OptionResolver<SequenceRun>, SequenceRunResolver<Collection<int, SequenceRun>> & CollectionResolver<SequenceRun>, SequenceRunResolver<LengthAwarePaginator<int, SequenceRun>> & PaginatorResolver<SequenceRun>> amongForAnyActor(list<string> $ids)
 */
class SequenceRunResolver extends ModelResolver implements ResolvesRecordsContract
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
    public static function numbered(int $number): SequenceRunResolver&RecordResolver
    {
        return self::makeRecord(static fn (JournalBuilder $query) => $query->forActor()->numberedInJournal($number)
            ->firstOr(SequenceRunMissing::throwing()->forNumber($number)));
    }

    /**
     * The journal's own read of a run the actor follows, outside that actor's requests.
     *
     * @return SequenceRunResolver<SequenceRun> & RecordResolver<SequenceRun>
     */
    public static function followedBy(ActorReference $follower, string $runId): SequenceRunResolver&RecordResolver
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
    public static function lockedById(string $id): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLockedById($query, $id));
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
     * @return ScopedRecords<SequenceRun, SequenceRunResolver<SequenceRun> & RecordResolver<SequenceRun>, SequenceRunResolver<Option<SequenceRun>> & OptionResolver<SequenceRun>, SequenceRunResolver<Collection<int, SequenceRun>> & CollectionResolver<SequenceRun>, SequenceRunResolver<LengthAwarePaginator<int, SequenceRun>> & PaginatorResolver<SequenceRun>>
     */
    protected static function scopeForAnyActor(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()->whereKey($id));
    }

    /**
     * The runs among these, whoever follows them.
     *
     * @param  list<string>  $ids
     * @return ScopedRecords<SequenceRun, SequenceRunResolver<SequenceRun> & RecordResolver<SequenceRun>, SequenceRunResolver<Option<SequenceRun>> & OptionResolver<SequenceRun>, SequenceRunResolver<Collection<int, SequenceRun>> & CollectionResolver<SequenceRun>, SequenceRunResolver<LengthAwarePaginator<int, SequenceRun>> & PaginatorResolver<SequenceRun>>
     */
    protected static function scopeAmongForAnyActor(array $ids): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()->whereKey($ids));
    }
}
