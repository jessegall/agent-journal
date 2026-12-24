<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Engine\Actors\Contracts\SubagentSource;
use App\Engine\Domains\Journal;
use App\Engine\Records\Attributes\ListedByOwner;
use App\Engine\Records\Enums\Whose;
use App\Engine\Reflection\Reflector;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Limits a query to the records of those an actor looks for, for every list of the agents and for their search alike.
 */
final readonly class RecordOwnerFilter
{
    public function __construct(private Journal $journal) {}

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
            Whose::Own => self::keepFoundBy($query, $column, [$actorId, ...$this->below($actorId)], $listed->withUsers),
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
     * Keeps the records of the actors, and what users wrote when every agent finds that.
     *
     * @param  Builder<*>  $query
     * @param  string  $column
     * @param  list<string>  $actorIds
     * @param  bool  $withUsers
     * @return void
     */
    private static function keepFoundBy(Builder $query, string $column, array $actorIds, bool $withUsers): void
    {
        $users = User::query()->select('id');

        $query->where(static fn (Builder $found): Builder => $found
            ->whereIn($column, $actorIds)
            ->when($withUsers, static fn (Builder $all): Builder => $all->orWhereIn($column, $users)));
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
