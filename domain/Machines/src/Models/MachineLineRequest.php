<?php

declare(strict_types=1);

namespace Domain\Machines\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Machines\Events\MachineEvent;
use Domain\Machines\Events\MachineLineChanged;
use Domain\Machines\Resources\MachineLineRequestResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * A press for a line that waits until the journal has the program.
 *
 * @property string $id
 * @property string $actor_id
 * @property ClearableOption<string> $machine_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forLine(\App\Engine\Options\Option<string> $machineId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('machine_line_requests')]
#[ReloadSignal(MachineEvent::class)]
final class MachineLineRequest extends RootModel
{
    use BelongsToOneActor;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['machine_id' => Option::NONE];

    /**
     * @column machine_id \App\Engine\Options\ClearableOption<string>
     *
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return ['machine_id' => ClearableOption::class];
    }

    // ----------[ Constructors ]----------

    /**
     * Keeps the press of the owner, once for each machine and once for a new one.
     *
     * @param  Actor  $owner
     * @param  Option<Machine>  $machine
     * @return self
     */
    public static function keep(Actor $owner, Option $machine = new None()): self
    {
        foreach ($machine as $known) {
            $known->assertOwnedBy($owner);
        }

        $machineId = $machine->map(static fn (Machine $known): string => $known->id);
        $request = self::query()->forActor($owner)->forLine($machineId)->option()->getOrElse(new self());

        if (! $request->exists) {
            $request->setActor($owner);

            foreach ($machineId as $id) {
                $request->machine_id = $id;
            }

            $request->save();
        }

        $request->tell();

        return $request;
    }

    // ----------[ Mutations ]----------

    /**
     * Raises the change of this press, so its page shows how it stands.
     */
    public function tell(): void
    {
        $machineId = $this->machine_id->getOrElse($this->id);

        $this->raise(new MachineLineChanged($machineId, $this->actor_id));
    }

    // ----------[ Internals ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): MachineLineRequestResource
    {
        return MachineLineRequestResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits results to presses for this machine, or for a new one without it.
     *
     * @param  Builder<static>  $query
     * @param  Option<string>  $machineId
     */
    #[Scope]
    protected function forLine(Builder $query, Option $machineId = new None()): void
    {
        foreach ($machineId as $id) {
            $query->where('machine_id', $id);

            return;
        }

        $query->whereNull('machine_id');
    }
}
