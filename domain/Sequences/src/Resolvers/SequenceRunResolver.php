<?php

declare(strict_types=1);

namespace Domain\Sequences\Resolvers;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Domain\Sequences\Exceptions\SequenceRunMissing;
use Domain\Sequences\Models\SequenceRun;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SequenceRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SequenceRun>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method SequenceRunResolver<T> byId(string $id)
 * @method SequenceRunResolver<T> byIds(list<string> $ids)
 * @method SequenceRunResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method SequenceRunResolver<T> ignoringMissing()
 * @method SequenceRunResolver<T> newestFirst()
 * @method SequenceRunResolver<T> followedByOrUnassigned(ActorReference $actor)
 * @method SequenceRunResolver<T> acrossActors()
 * @method SequenceRunResolver<T> ownedBy(ActorReference $actor)
 * @method SequenceRunResolver<T> byActor(ActorReference $actor)
 * @method SequenceRunResolver<T> acrossOwners()
 * @method SequenceRunResolver<T> numberedInJournal(int $number)
 * @method SequenceRunResolver<T> withReference(string|int $reference)
 * @method SequenceRunResolver<T> createdBefore(CarbonImmutable $moment)
 * @method SequenceRunResolver<T> createdAfter(CarbonImmutable $moment)
 * @method SequenceRunResolver<T> oldestFirst()
 * @method SequenceRunResolver<T> updatedSince(CarbonImmutable $moment)
 * @method SequenceRunResolver<T> ofSequence(string $sequenceId)
 * @method SequenceRunResolver<T> ofNumberGroup(string $numberGroupId)
 *
 * @deprecated
 */
class SequenceRunResolver extends ModelResolver
{
    /**
     * @return class-string<SequenceRun>
     */
    public static function modelClass(): string
    {
        return SequenceRun::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return SequenceRunResolver<SequenceRun>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return SequenceRunResolver<Option<SequenceRun>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return SequenceRunResolver<Collection<int, SequenceRun>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return SequenceRunResolver<LengthAwarePaginator<int, SequenceRun>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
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
     * The refusal of an id no SequenceRun has.
     */
    protected static function missing(string $id): Exception
    {
        return SequenceRunMissing::forId($id);
    }
}
