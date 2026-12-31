<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Actors\StartedAgentReader;
use App\Engine\Domains\FoundByAny;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ListedByOwner;
use App\Engine\Records\Attributes\ListedWithin;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Contracts\ViewerOnlyRecord;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\Dto\OwnerChoice;
use App\Engine\Records\Dto\OwnerFacts;
use App\Engine\Records\Enums\OwnerGroup;
use App\Engine\Records\Exceptions\ShareRefused;
use App\Engine\Records\Models\RecordShare;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Reflection\Reflector;
use App\Models\User;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Builder;

/**
 * Limits a query to the records of those an actor looks for, for every list of the agents and for their search alike.
 */
#[Scoped]
final readonly class RecordOwnerFilter
{
    public function __construct(
        private StartedAgentReader $startedAgents,
        private RecordTypeRegistry $types,
        private AudienceReader $audiences,
        private ReflectorFactory $reflectors,
        private UserReader $users,
    ) {}

    /**
     * Limits the query to the records of the owner; those inside another record go by the one they stand in. A query for
     * records that belong to nobody stays as it is.
     *
     * @param  Builder<*>  $query
     * @param  OwnerChoice  $owner
     * @param  string  $actorId
     * @param  Option<OwnerFacts>  $facts
     * @return void
     */
    public function limit(Builder $query, OwnerChoice $owner, string $actorId, Option $facts = new None()): void
    {
        $model = $this->reflectors->make($query->getModel()::class);

        foreach ($model->findAttribute(ListedByOwner::class) as $listed) {
            $this->limitListed($query, $owner, $actorId, $listed, $facts);
        }

        foreach ($model->findAttribute(ListedWithin::class) as $inner) {
            $wholes = $inner->whole::query();

            $this->limit($wholes, $owner, $actorId, $facts);

            $query->whereIn($query->qualifyColumn($inner->column), $wholes->select('id'));
        }
    }

    /**
     * Limits the query by the column with the owner of its records.
     *
     * @param  Builder<*>  $query
     * @param  OwnerChoice  $owner
     * @param  string  $actorId
     * @param  ListedByOwner  $listed
     * @param  Option<OwnerFacts>  $facts
     * @return void
     */
    private function limitListed(
        Builder $query,
        OwnerChoice $owner,
        string $actorId,
        ListedByOwner $listed,
        Option $facts = new None(),
    ): void {
        $column = $query->qualifyColumn($listed->column);

        foreach ($owner->actorId as $ownerId) {
            $query->where($column, $ownerId);

            return;
        }

        $owners = $facts->getOrCall(fn (): OwnerFacts => $this->factsFor($owner, $actorId, $listed->isPassedDown));
        $actorIds = $owners->actorIds($listed->isPassedDown);

        match ($owner->group) {
            OwnerGroup::Mine => $this->keepFoundBy($query, $column, $owners, $listed->isPassedDown),
            OwnerGroup::StartedAgents => $query->whereIn($column, $owners->startedIds),
            OwnerGroup::Other => self::leaveOut($query, $column, $actorIds),
            OwnerGroup::Project, OwnerGroup::All => $query,
        };
    }

    /**
     * Keeps the records of the actor and the agents below it and those shared with it. Records that are passed down
     * also come from the agents above it, with what was shared with those, and from users.
     *
     * @param  Builder<*>  $query
     * @param  string  $column
     * @param  OwnerFacts  $owners
     * @param  bool  $isPassedDown
     * @return void
     */
    private function keepFoundBy(Builder $query, string $column, OwnerFacts $owners, bool $isPassedDown): void
    {
        $actorIds = $owners->actorIds($isPassedDown);
        $audiences = $owners->audiences($isPassedDown);
        $shared = RecordShare::query()->recordIdsWithAny($query->getModel()->getMorphClass(), $audiences);
        $ofActors = self::keysWhere($query, $column, $actorIds);
        $finds = [$ofActors, $shared->toBase()];

        if ($isPassedDown) {
            // Their ids as values: a column of text compares with them by its index.
            $finds[] = self::keysWhere($query, $column, $this->users->ids());
        }

        // Each find has an index of its own, which one condition with three choices has not.
        $query->where(static fn (Builder $found) => FoundByAny::keep($found, $finds));
    }

    /**
     * A find of the keys of the records whose column holds one of the ids.
     *
     * @param  Builder<*>  $query
     * @param  string  $column
     * @param  list<string>  $ids
     * @return \Illuminate\Database\Query\Builder
     */
    private static function keysWhere(Builder $query, string $column, array $ids): \Illuminate\Database\Query\Builder
    {
        return self::keysOf($query)->whereIn($column, $ids);
    }

    /**
     * A find of the keys of the records the query is about.
     *
     * @param  Builder<*>  $query
     * @return \Illuminate\Database\Query\Builder
     */
    private static function keysOf(Builder $query): \Illuminate\Database\Query\Builder
    {
        return $query->getModel()->newQuery()->select($query->getModel()->getQualifiedKeyName())->toBase();
    }

    /**
     * The ownership facts shared by queries that look for the same owners, read once in a request.
     */
    public function factsFor(OwnerChoice $owner, string $actorId, bool $isPassedDown = true): OwnerFacts
    {
        if ($owner->actorId->isDefined() || $owner->group->isOneOf(OwnerGroup::Project, OwnerGroup::All)) {
            return new OwnerFacts($actorId, [], [], [Audience::ofActor($actorId)], []);
        }

        $group = $owner->group;

        return once(fn (): OwnerFacts => $this->readFacts($group, $actorId, $isPassedDown));
    }

    /**
     * Reads who stands above and below the actor, and what it belongs to, as far as the group asks for it.
     */
    private function readFacts(OwnerGroup $group, string $actorId, bool $isPassedDown): OwnerFacts
    {
        $actorAudience = Audience::ofActor($actorId);
        $startedIds = $this->startedAgents->idsBelow($actorId);
        $includesAbove = $isPassedDown && $group->isNot(OwnerGroup::StartedAgents);
        $aboveIds = $this->idsAboveActor($includesAbove, $actorId);

        if ($group->isNot(OwnerGroup::Mine)) {
            return new OwnerFacts($actorId, $startedIds, $aboveIds, [$actorAudience], []);
        }

        $ownAudiences = $this->audiences->audiencesOf($actorId);
        $inherited = array_map($this->audiences->audiencesOf(...), $aboveIds);

        return new OwnerFacts($actorId, $startedIds, $aboveIds, $ownAudiences, array_merge(...$inherited));
    }

    /**
     * Refuses a record that belongs to nobody or stands inside another, and one that neither the actor nor an agent
     * below it has. A user may decide about every record.
     */
    public function assertOwned(RecordReference $record, Actor $actor): void
    {
        $class = $this->types->classOf($record->type);

        if ($this->reflectors->make($class)->hasAttribute(ListedWithin::class)) {
            throw ShareRefused::insideAnother($record->toText());
        }

        $query = $class::query()->whereKey($record->id);

        if (Reflector::isStrictSubtype($class, ViewerOnlyRecord::class)) {
            self::assertSharable($record, $actor, $query->option());

            return;
        }

        $reflector = $this->reflectors->make($query->getModel()::class);

        $listed = $reflector->findAttribute(ListedByOwner::class)
            ->getOrThrow(ShareRefused::foundByAll($record->toText()));

        if (User::query()->whereKey($actor->actorId())->exists()) {
            return;
        }

        $ownerIds = [$actor->actorId(), ...$this->startedAgents->idsBelow($actor->actorId())];
        $isOwned = $query->whereIn($listed->column, $ownerIds)->exists();

        if (! $isOwned) {
            throw ShareRefused::notYours($record->toText());
        }
    }

    /**
     * Asks a record only its viewers may see itself whether the actor may share it; one that is gone is nobody's.
     *
     * @param  RecordReference  $record
     * @param  Actor  $actor
     * @param  Option<RootModel>  $found
     * @return void
     */
    private static function assertSharable(RecordReference $record, Actor $actor, Option $found = new None()): void
    {
        $shared = $found->getOrThrow(ShareRefused::notYours($record->toText()));

        /**
         * @var ViewerOnlyRecord&RootModel $shared
         */
        $shared->assertSharableBy($actor);
    }

    /**
     * The actor that has the record; none for one nobody has, or whose type belongs to nobody.
     *
     * @param  RecordReference  $record
     * @return Option<string>
     */
    public function ownerIdOf(RecordReference $record): Option
    {
        $class = $this->types->classOf($record->type);

        foreach ($this->reflectors->make($class)->findAttribute(ListedByOwner::class) as $listed) {
            $ownerId = $class::query()->whereKey($record->id)->toBase()->value($listed->column);

            return Option::fromValue($ownerId);
        }

        return None::create();
    }

    /**
     * The ids of the records of the type the actor has itself, as far as who acts now may see them; none for a type
     * whose records belong to nobody.
     *
     * @param  string  $type
     * @param  string  $actorId
     * @return list<string>
     */
    public function idsOwnedBy(string $type, string $actorId): array
    {
        $class = $this->types->classOf($type);
        $owned = [];

        foreach ($this->reflectors->make($class)->findAttribute(ListedByOwner::class) as $listed) {
            // A draft stays with who writes it, and is not found by its id before it is published.
            foreach ($class::offeredQuery()->where($listed->column, $actorId)->orderBy('id')->textsOf('id') as $id) {
                $owned[] = new RecordReference($type, $id);
            }
        }

        return array_column($this->types->withoutHidden($class, $owned), 'id');
    }

    /**
     * Keeps the records of everybody but the actors, also those nobody has.
     *
     * @param  Builder<*>  $query
     * @param  string  $column
     * @param  list<string>  $actorIds
     * @return void
     */
    private static function leaveOut(Builder $query, string $column, array $actorIds): void
    {
        $query->where(static fn (Builder $found): Builder => $found
            ->whereNotIn($column, $actorIds)
            ->orWhereNull($column));
    }

    /**
     * The ids of the agents above the actor, when they are included.
     *
     * @param  bool  $includesAbove
     * @param  string  $actorId
     * @return list<string>
     */
    private function idsAboveActor(bool $includesAbove, string $actorId): array
    {
        if (! $includesAbove) {
            return [];
        }

        return $this->startedAgents->idsAbove($actorId);
    }
}
