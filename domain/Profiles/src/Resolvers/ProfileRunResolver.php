<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\States\Dtos\WorkReference;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Domain\Profiles\Models\ProfileRun;
use Domain\Profiles\Resolvers\Scopes\ProfileRunResolverScopes;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProfileRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProfileRun>
 */
class ProfileRunResolver extends ModelResolver
{
    use ProfileRunResolverScopes;

    /**
     * @return class-string<ProfileRun>
     */
    public static function modelClass(): string
    {
        return ProfileRun::class;
    }

    /**
     * The ProfileRun of the id; a missing one is refused by name.
     *
     * @return ProfileRunResolver<ProfileRun>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ProfileRun of the id, or none.
     *
     * @return ProfileRunResolver<Option<ProfileRun>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ProfileRun of the ids, in key order; a missing one is refused by name.
     *
     * @return ProfileRunResolver<Collection<int, ProfileRun>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The run a trigger is answered by: the run it started, else the actor's unfinished run on this work, which the
     * new trigger continues; none when it starts a new run.
     *
     * @return ProfileRunResolver<Option<ProfileRun>>
     */
    public static function continuedBy(ActorReference $actor, WorkReference $work, string $reference): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readContinuedBy($query, $actor, $work, $reference));
    }

    /**
     * The sequence the actor's next run on this work takes, after the others.
     *
     * @return ProfileRunResolver<int>
     */
    public static function nextSequenceOf(ActorReference $actor, WorkReference $work): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readNextSequenceOf($query, $actor, $work));
    }

    /**
     * @param  JournalBuilder<ProfileRun>  $query
     * @return Option<ProfileRun>
     */
    private static function readContinuedBy(JournalBuilder $query, ActorReference $actor, WorkReference $work, string $reference): Option
    {
        $runs = $query->acrossActors()->ownedBy($actor)->ofWork($work->key);
        $started = (clone $runs)->underTrigger($reference)->first();

        return Option::fromValue($started ?? (clone $runs)->unfinished()->first());
    }

    /**
     * @param  JournalBuilder<ProfileRun>  $query
     */
    private static function readNextSequenceOf(JournalBuilder $query, ActorReference $actor, WorkReference $work): int
    {
        return (int) $query->acrossActors()->ownedBy($actor)->ofWork($work->key)->max('sequence') + 1;
    }
}
