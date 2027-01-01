<?php

declare(strict_types=1);

namespace App\Engine\Health\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Health\CommandStartCounter;
use App\Engine\Health\Dto\CommandPlace;
use App\Engine\Health\Dto\CommandStartCount;
use App\Engine\Health\Resources\AgentActivityResource;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * How many commands one agent started on one machine in each ten seconds of the last eight minutes.
 *
 * @property string $id
 * @property ClearableOption<string> $owner_id
 * @property ClearableOption<string> $machine_id
 * @property string $actor_id
 * @property array<int, int> $intervals
 * @property Carbon $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forUser(string $userId)
 * @method static \App\Engine\Domains\ModelQuery<static> forUserOrJournal(string $userId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> onMachine(string $machineId)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> recent()
 * @method static \App\Engine\Domains\ModelQuery<static> stale()
 *
 * @mixin \Eloquent
 */
#[Table('agent_activity')]
final class AgentActivity extends RootModel
{
    /**
     * The most rows read at once.
     */
    public const int ROWS_LIMIT = 1000;

    /**
     * How many seconds a row is shown after its last start, and a little longer.
     */
    public const int KEPT_SECONDS = 540;

    /**
     * How many counts make a minute.
     */
    private const int INTERVALS_PER_MINUTE = 60 / CommandStartCounter::INTERVAL_SECONDS;

    public const null CREATED_AT = null;

    /**
     * {@inheritDoc}
     *
     * @column intervals array<int, int>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'owner_id' => ClearableOption::class,
            'machine_id' => ClearableOption::class,
            'intervals' => 'array',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A row without any start yet, not written.
     *
     * @param  CommandPlace  $place
     * @param  string  $actorId
     * @param  Option<string>  $ownerId
     * @return self
     */
    public static function of(CommandPlace $place, string $actorId, Option $ownerId = new None()): self
    {
        $row = new self();

        $row->id = $row->newUniqueId();
        $row->owner_id = $ownerId;
        $row->machine_id = $place->machineId;
        $row->actor_id = $actorId;
        $row->intervals = [];

        return $row;
    }

    // ----------[ Mutations ]----------

    /**
     * Sets how many commands started in the ten seconds of the count, and leaves out those before the oldest kept.
     *
     * @param  CommandStartCount  $count
     * @param  int  $oldest
     * @return void
     */
    public function addCount(CommandStartCount $count, int $oldest): void
    {
        $intervals = [$count->interval => $count->starts] + $this->intervals;

        $this->intervals = array_filter($intervals, static fn (int $at): bool => $at >= $oldest, ARRAY_FILTER_USE_KEY);
        $this->updated_at = Carbon::now();
    }

    /**
     * Writes the rows in one query, however many there are.
     *
     * @param  list<self>  $rows
     */
    public static function keepAll(array $rows): void
    {
        $values = array_map(static fn (self $row): array => $row->getAttributes(), $rows);
        $columns = array_fill_keys(['id', 'owner_id', 'machine_id', 'actor_id', 'intervals', 'updated_at'], null);

        self::query()->upsert(
            array_map(array_replace($columns, ?), $values),
            ['owner_id', 'machine_id', 'actor_id'],
            ['intervals', 'updated_at'],
        );
    }

    /**
     * Deletes the rows that are no longer shown.
     */
    public static function deleteOld(): void
    {
        self::query()->stale()->delete();
    }

    // ----------[ Getters ]----------

    /**
     * How many commands started in the minute, counted from the epoch.
     */
    public function startsIn(int $minute): int
    {
        $first = $minute * self::INTERVALS_PER_MINUTE;
        $ofMinute = array_flip(range($first, $first + self::INTERVALS_PER_MINUTE - 1));

        return array_sum(array_intersect_key($this->intervals, $ofMinute));
    }

    /**
     * The last whole minute of what was collected up to the ten seconds.
     */
    public static function minuteBefore(int $until): int
    {
        return intdiv($until, self::INTERVALS_PER_MINUTE) - 1;
    }

    /**
     * Where the commands of the row run.
     */
    public function place(): CommandPlace
    {
        return new CommandPlace($this->machine_id, $this->machine_id->isEmpty() && $this->owner_id->isEmpty());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): AgentActivityResource
    {
        return AgentActivityResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the rows that are still shown.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function recent(Builder $query): void
    {
        $query->where('updated_at', '>=', CarbonImmutable::now()->subSeconds(self::KEPT_SECONDS));
    }

    /**
     * Limits the query to the rows that are no longer shown.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function stale(Builder $query): void
    {
        $query->where('updated_at', '<', CarbonImmutable::now()->subSeconds(self::KEPT_SECONDS));
    }

    /**
     * Limits the query to the rows of the user.
     *
     * @param  Builder<self>  $query
     * @param  string  $userId
     */
    #[Scope]
    protected function forUser(Builder $query, string $userId): void
    {
        $query->where('owner_id', $userId);
    }

    /**
     * Limits the query to the rows of the user and those of the journal's own machine.
     *
     * @param  Builder<self>  $query
     * @param  string  $userId
     */
    #[Scope]
    protected function forUserOrJournal(Builder $query, string $userId): void
    {
        $query->where(static fn (Builder $rows) => $rows->where('owner_id', $userId)->orWhereNull('owner_id'));
    }

    /**
     * Limits the query to the rows of one connected machine.
     *
     * @param  Builder<self>  $query
     * @param  string  $machineId
     */
    #[Scope]
    protected function onMachine(Builder $query, string $machineId): void
    {
        $query->where('machine_id', $machineId);
    }
}
