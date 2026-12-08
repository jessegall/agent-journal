<?php

declare(strict_types=1);

namespace Domain\Sequences\Resolvers;

use App\Actors\ActorReference;
use App\Models\Support\ActorScope;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Sequences\Exceptions\SequenceRunMissing;
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Resolvers\Scopes\SequenceRunResolverScopes;
use Exception;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SequenceRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SequenceRun>
 */
class SequenceRunResolver extends ModelResolver
{
    use SequenceRunResolverScopes;

    /**
     * @return class-string<SequenceRun>
     */
    public static function modelClass(): string
    {
        return SequenceRun::class;
    }

    /**
     * The SequenceRun of the id; a missing one is refused by name.
     *
     * @return SequenceRunResolver<SequenceRun>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The SequenceRun of the id, or none.
     *
     * @return SequenceRunResolver<Option<SequenceRun>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every SequenceRun of the ids, in key order; a missing one is refused by name.
     *
     * @return SequenceRunResolver<Collection<int, SequenceRun>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The run of this number among those the caller may read.
     *
     * @return SequenceRunResolver<SequenceRun>
     */
    public static function numbered(int $number): SequenceRunResolver
    {
        return self::reading(static fn (JournalBuilder $query) => $query->forActor()->numberedInJournal($number)
            ->firstOr(SequenceRunMissing::throwing()->forNumber($number)));
    }

    /**
     * The journal's own read of a run the actor follows, outside that actor's requests.
     *
     * @return SequenceRunResolver<SequenceRun>
     */
    public static function followedBy(ActorReference $follower, string $runId): SequenceRunResolver
    {
        return self::reading(static fn (JournalBuilder $query) => $query->ownedBy($follower)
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
     * @return ScopedRecordSelection<SequenceRun>
     */
    public static function forAnyoneWithId(string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()->whereKey($id));
    }

    /**
     * The runs among these, whoever follows them.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<SequenceRun>
     */
    public static function forAnyoneAmong(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()->whereKey($ids));
    }
}
