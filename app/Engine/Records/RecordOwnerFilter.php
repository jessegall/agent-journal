<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\SubagentSource;
use App\Engine\Domains\Journal;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ListedByOwner;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Enums\Whose;
use App\Engine\Records\Exceptions\ShareRefused;
use App\Engine\Records\Models\RecordShare;
use App\Engine\Reflection\Reflector;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Limits a query to the records of those an actor looks for, for every list of the agents and for their search alike.
 */
final readonly class RecordOwnerFilter
{
    public function __construct(
        private Journal $journal,
        private RecordTypeRegistry $types,
        private AudienceReader $audiences,
    ) {}

    /**
     * Limits the query; one for records that belong to nobody stays as it is.
     *
     * @param  Builder<*>  $query
     * @param  Whose  $whose
     * @param  string  $actorId
     * @return void
     */
    public function limit(Builder $query, Whose $whose, string $actorId): void
    {
        foreach (Reflector::of($query->getModel()::class)->findAttribute(ListedByOwner::class) as $listed) {
            $this->limitListed($query, $whose, $actorId, $listed);
        }
    }

    /**
     * Limits the query by the column with the owner of its records.
     *
     * @param  Builder<*>  $query
     * @param  Whose  $whose
     * @param  string  $actorId
     * @param  ListedByOwner  $listed
     * @return void
     */
    private function limitListed(Builder $query, Whose $whose, string $actorId, ListedByOwner $listed): void
    {
        $column = $query->qualifyColumn($listed->column);

        match ($whose) {
            Whose::Own => $this->keepFoundBy($query, $column, $actorId, $listed->withUsers),
            Whose::Subagents => $query->whereIn($column, $this->below($actorId)),
            Whose::Others => self::leaveOut($query, $column, [$actorId, ...$this->below($actorId)]),
            Whose::Project, Whose::All => $query,
        };
    }

    /**
     * The actors of every agent below the actor.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    private function below(string $actorId): array
    {
        $below = [];

        foreach ($this->journal->extensions()->implementing(SubagentSource::class)->make() as $source) {
            array_push($below, ...$source->actorIdsBelow($actorId));
        }

        return $below;
    }

    /**
     * Keeps the records of the actor and its subagents, those shared with it, and what users wrote when every agent finds
     * that.
     *
     * @param  Builder<*>  $query
     * @param  string  $column
     * @param  string  $actorId
     * @param  bool  $withUsers
     * @return void
     */
    private function keepFoundBy(Builder $query, string $column, string $actorId, bool $withUsers): void
    {
        $actorIds = [$actorId, ...$this->below($actorId)];
        $users = User::query()->select('id');

        $shared = RecordShare::query()
            ->ofTypeWithAny($query->getModel()->getMorphClass(), $this->audiences->audiencesOf($actorId))
            ->select('record_id');

        $query->where(static fn (Builder $found): Builder => $found
            ->whereIn($column, $actorIds)
            ->orWhereIn($query->qualifyColumn('id'), $shared)
            ->when($withUsers, static fn (Builder $all): Builder => $all->orWhereIn($column, $users)));
    }

    /**
     * Refuses a record that belongs to nobody, and one that neither the actor nor an agent below it has. A user may
     * decide about every record.
     */
    public function assertOwned(RecordReference $record, Actor $actor): void
    {
        $query = $this->types->classOf($record->type)::query()->whereKey($record->id);

        $listed = Reflector::of($query->getModel()::class)->findAttribute(ListedByOwner::class)
            ->getOrThrow(ShareRefused::foundByAll($record->toText()));

        if (User::query()->whereKey($actor->actorId())->exists()) {
            return;
        }

        $isOwned = $query->whereIn($listed->column, [$actor->actorId(), ...$this->below($actor->actorId())])->exists();

        if (! $isOwned) {
            throw ShareRefused::notYours($record->toText());
        }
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

        return Reflector::of($class)->findAttribute(ListedByOwner::class)->flatMap(
            static fn (ListedByOwner $listed): Option => Option::fromValue(
                $class::query()->whereKey($record->id)->toBase()->value($listed->column),
            ),
        );
    }

    /**
     * The ids of the records of the type the actor has itself, as far as who acts now may see them; none for a type whose
     * records belong to nobody.
     *
     * @param  string  $type
     * @param  string  $actorId
     * @return list<string>
     */
    public function idsOwnedBy(string $type, string $actorId): array
    {
        $class = $this->types->classOf($type);

        $owned = Reflector::of($class)->findAttribute(ListedByOwner::class)
            ->map(static fn (ListedByOwner $listed): array => $class::query()
                ->where($listed->column, $actorId)
                ->orderBy('id')
                ->pluck('id')
                ->map(static fn (string $id): RecordReference => new RecordReference($type, $id))
                ->values()
                ->all())
            ->getOrElse([]);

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
}
