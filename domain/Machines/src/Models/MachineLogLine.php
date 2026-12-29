<?php

declare(strict_types=1);

namespace Domain\Machines\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Pruning\Attributes\KeepsNewest;
use App\Engine\Pruning\Contracts\Prunable;
use Domain\Machines\Dto\MachineLogEntry;
use Domain\Machines\Enums\MachineLogType;
use Domain\Machines\Resources\MachineLogLineResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * One line of the log of the machines, of which only the newest of the whole journal are kept.
 *
 * @property string $id
 * @property string $actor_id
 * @property ClearableOption<string> $machine_id
 * @property MachineLogType $type
 * @property ClearableOption<string> $door
 * @property ClearableOption<string> $caller
 * @property int $times
 * @property string $fingerprint
 * @property Carbon $last_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $name
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[KeepsNewest(self::KEPT)]
#[Table('machine_log_lines')]
final class MachineLogLine extends RootModel implements Prunable
{
    use BelongsToOneActor;

    /**
     * The key of the setting that holds how many lines are kept.
     */
    public const string KEPT = 'machines.log_kept';

    /**
     * How many are kept unless an owner says otherwise.
     */
    public const int KEPT_DEFAULT = 1000;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'machine_id' => Option::NONE,
        'door' => Option::NONE,
        'caller' => Option::NONE,
        'name' => Option::NONE,
        'times' => 0,
    ];

    /**
     * @column machine_id \App\Engine\Options\ClearableOption<string>
     * @column door \App\Engine\Options\ClearableOption<string>
     * @column caller \App\Engine\Options\ClearableOption<string>
     * @column name \App\Engine\Options\ClearableOption<string>
     *
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'machine_id' => ClearableOption::class,
            'type' => MachineLogType::class,
            'door' => ClearableOption::class,
            'caller' => ClearableOption::class,
            'name' => ClearableOption::class,
            'times' => 'integer',
            'last_at' => 'datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Writes the entry down; one that says the same as a line there counts up in that line.
     */
    public static function createOrRepeat(MachineLogEntry $entry): self
    {
        $line = self::query()->where('fingerprint', $entry->fingerprint())->firstOrNew();

        $line->actor_id = $entry->actorId;
        $line->type = $entry->type;
        $line->fingerprint = $entry->fingerprint();

        foreach ($entry->machineId as $machineId) {
            $line->machine_id = $machineId;
        }

        foreach ($entry->door as $door) {
            $line->door = $door;
        }

        foreach ($entry->caller as $caller) {
            $line->caller = $caller;
        }

        foreach ($entry->name as $name) {
            $line->name = $name;
        }

        $line->times++;
        $line->last_at = now();

        $line->save();

        return $line;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function prunable(): ModelQuery
    {
        return self::query()->newestFirst();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): MachineLogLineResource
    {
        return MachineLogLineResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * The lines, the one that happened last first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('last_at')->orderByDesc('id');
    }
}
