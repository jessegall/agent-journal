<?php

declare(strict_types=1);

namespace Domain\Sequences\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use Domain\Sequences\Exceptions\SequenceRunMissing;
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Resolvers\Concerns\SequenceRunResolverIdeSupport;
use Domain\Sequences\Resolvers\Scopes\SequenceRunResolverScopes;
use Exception;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Actors\ActorReference;
use Carbon\CarbonImmutable;

/**
 * The SequenceRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SequenceRun>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static SequenceRunResolver<SequenceRun> one(string $id)
 * @method static SequenceRunResolver<Option<SequenceRun>> option(string $id)
 * @method static SequenceRunResolver<Collection<int, SequenceRun>> collection(string|iterable ...$ids)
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
     * The run of this number among those the caller may read.
     *
     * @return SequenceRunResolver<SequenceRun>
     */
    public static function numbered(int $number): SequenceRunResolver
    {
        return self::reading(static fn (JournalBuilder $query) => $query->forActor()->numberedInJournal($number)
            ->firstOr(SequenceRunMissing::throwing()->forNumber($number)));
    }

    protected static function missing(string $id): Exception
    {
        return SequenceRunMissing::forId($id);
    }
}
