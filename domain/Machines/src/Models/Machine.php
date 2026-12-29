<?php

declare(strict_types=1);

namespace Domain\Machines\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Secrets\Concerns\HoldsOneTimeCode;
use Domain\Machines\Data\ChangeMachineLimitData;
use Domain\Machines\Data\ConnectMachineData;
use Domain\Machines\Data\MachineRoomData;
use Domain\Machines\Data\MachineStateData;
use Domain\Machines\Data\RenameMachineData;
use Domain\Machines\Enums\MachineStatus;
use Domain\Machines\Events\MachineChanged;
use Domain\Machines\Events\MachineEvent;
use Domain\Machines\Exceptions\MachineRefused;
use Domain\Machines\Resources\MachineResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;
use SensitiveParameter;

/**
 * A machine with its own key and the actor who may put agents there.
 *
 * @implements ApiRecordProvider<MachineResource>
 *
 * @property string $id
 * @property string $actor_id
 * @property ClearableOption<string> $name
 * @property ClearableOption<string> $code_digest
 * @property Carbon $code_expires_at
 * @property ClearableOption<string> $key_digest
 * @property ClearableOption<string> $seen_until
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $worker_id
 * @property ClearableOption<string> $duplicate_until
 * @property list<string> $drivers
 * @property int $memory_megabytes
 * @property int $free_memory_megabytes
 * @property int $free_disk_megabytes
 * @property ClearableOption<int> $agents_at_once
 *
 * @method static \App\Engine\Domains\ModelQuery<static> connected()
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> quietForAWhile()
 * @method static \App\Engine\Domains\ModelQuery<static> takingWork()
 * @method static \App\Engine\Domains\ModelQuery<static> waitingOnLine()
 * @method static \App\Engine\Domains\ModelQuery<static> withOpenCode(string $code)
 *
 * @mixin \Eloquent
 */
#[Table('machines')]
#[ReloadSignal(MachineEvent::class)]
final class Machine extends RootModel implements ApiRecordProvider
{
    use BelongsToOneActor;
    use HoldsOneTimeCode;

    private const int CODE_MINUTES = 5;

    private const int ONLINE_MINUTES = 2;

    private const int WAIT_MINUTES = 10;

    private const int MEMORY_PER_AGENT_MEGABYTES = 8192;

    /**
     * The words that name a place and so no machine.
     */
    private const array RESERVED_NAMES = ['any', 'here'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'name' => Option::NONE,
        'code_digest' => Option::NONE,
        'key_digest' => Option::NONE,
        'seen_until' => Option::NONE,
        'worker_id' => Option::NONE,
        'duplicate_until' => Option::NONE,
        'agents_at_once' => Option::NONE,
    ];

    /**
     * What proves who the machine is and what it last reported, which no other part of the journal reads.
     *
     * @var list<string>
     */
    protected $hidden = [
        'code_digest',
        'code_expires_at',
        'key_digest',
        'worker_id',
        'seen_until',
        'duplicate_until',
        'memory_megabytes',
        'free_memory_megabytes',
        'free_disk_megabytes',
        'agents_at_once',
    ];

    /**
     * The machine fields that carry optional values, dates and reported resources.
     *
     * @column agents_at_once \App\Engine\Options\ClearableOption<int>
     * @column drivers list<string>
     *
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'name' => ClearableOption::class,
            'code_digest' => ClearableOption::class,
            'code_expires_at' => 'datetime',
            'key_digest' => ClearableOption::class,
            'seen_until' => ClearableOption::class,
            'worker_id' => ClearableOption::class,
            'duplicate_until' => ClearableOption::class,
            'drivers' => 'array',
            'memory_megabytes' => 'integer',
            'free_memory_megabytes' => 'integer',
            'free_disk_megabytes' => 'integer',
            'agents_at_once' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Starts a ten-minute line that one machine may use.
     */
    public static function create(Actor $owner): self
    {
        $machine = new self();

        $machine->setActor($owner);

        $machine->id = $machine->newUniqueId();
        $machine->code_expires_at = now()->addMinutes(self::CODE_MINUTES)->startOfSecond();

        $code = $machine->codeValue();

        $machine->code_digest = self::digestOf($code);

        $machine->save();

        $machine->raise(new MachineChanged($machine->id, $machine->actor_id));

        return $machine;
    }

    // ----------[ Mutations ]----------

    /**
     * Uses the line once and starts accepting the key of the machine that chose its name.
     */
    public function connect(ConnectMachineData $data, #[SensitiveParameter] string $code): void
    {
        $this->assertAcceptsCode($code);

        $this->assertNameAvailable($data->name);

        $this->fillFromData($data);

        $this->seen_until = now()->addMinutes(self::ONLINE_MINUTES)->toIso8601String();

        $this->code_digest->clear();

        $this->save();

        $this->raise(new MachineChanged($this->id, $this->actor_id));
    }

    /**
     * Gives the machine another name.
     */
    public function rename(RenameMachineData $data): void
    {
        $this->assertNameAvailable($data->name);

        $this->fillFromData($data);

        $this->save();

        $this->raise(new MachineChanged($this->id, $this->actor_id));
    }

    /**
     * Revokes the machine's key and removes its entry from Settings.
     */
    public function remove(): void
    {
        $this->delete();

        $this->raise(new MachineChanged($this->id, $this->actor_id));
    }

    /**
     * Saves the limit chosen by the machine's owner.
     */
    public function changeLimit(ChangeMachineLimitData $data): void
    {
        $this->fillFromData($data);

        $this->save();

        $this->raise(new MachineChanged($this->id, $this->actor_id));
    }

    /**
     * Updates the lease and resources of the worker that has the machine's key.
     */
    public function report(MachineStateData $reading, #[SensitiveParameter] string $key): void
    {
        $this->assertKey($key);

        $before = $this->status();
        $until = now()->addMinutes(self::ONLINE_MINUTES)->toIso8601String();

        if ($this->hasAnotherWorker($reading->workerId)) {
            $this->duplicate_until = $until;
        } else {
            $this->worker_id = $reading->workerId;
            $this->seen_until = $until;
            $this->drivers = $reading->drivers;
            $this->memory_megabytes = $reading->memoryMegabytes;
            $this->free_memory_megabytes = $reading->freeMemoryMegabytes;
            $this->free_disk_megabytes = $reading->freeDiskMegabytes;

            foreach ($reading->agentsAtOnce as $limit) {
                $this->agents_at_once = $limit;
            }
        }

        $this->save();

        if ($before->isNot($this->status())) {
            $this->raise(new MachineChanged($this->id, $this->actor_id));
        }
    }

    /**
     * Keeps the room of the machine for this read, from what is taken and waits on it now.
     */
    public function keepRoom(int $placesTaken, int $waitingProcesses): void
    {
        $default = max(1, intdiv($this->memory_megabytes, self::MEMORY_PER_AGENT_MEGABYTES));
        $agentsAtOnce = $this->agents_at_once->getOrElse($default);
        $room = new MachineRoomData($placesTaken, $agentsAtOnce, $this->free_memory_megabytes, $waitingProcesses);

        $this->setRelation('room', $room);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the machine's last contact still permits new work.
     */
    public function isOnline(): bool
    {
        return $this->seen_until->filter(static fn (string $until): bool => Carbon::parse($until)->isFuture())
            ->isDefined();
    }

    /**
     * Whether another worker still holds the active lease.
     */
    private function hasAnotherWorker(string $workerId): bool
    {
        return $this->isOnline() && $this->worker_id->filter(static fn (string $id): bool => $id !== $workerId)
            ->isDefined();
    }

    /**
     * Whether the pairing line still accepts a connection.
     */
    #[Override]
    protected function isWaitingOnCode(): bool
    {
        return $this->pendingCode()->isOpen();
    }

    // ----------[ Getters ]----------

    /**
     * Distinguishes a dead connection from duplicate workers that must wait.
     */
    public function status(): MachineStatus
    {
        $duplicate = $this->duplicate_until->filter(static fn (string $time): bool => Carbon::parse($time)->isFuture());

        return match (true) {
            $duplicate->isDefined() => MachineStatus::Duplicate,
            $this->isOnline() => MachineStatus::Online,
            default => MachineStatus::Offline,
        };
    }

    /**
     * The reserved and available places; none when the read did not ask for them.
     *
     * @return Option<MachineRoomData>
     */
    public function loadedRoom(): Option
    {
        return Option::fromArraysValue($this->getRelations(), 'room');
    }

    // ----------[ Internals ]----------

    /**
     * The current connection details available to the machine's user.
     */
    #[Override]
    public function asResource(): MachineResource
    {
        return MachineResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a worker whose key no longer belongs to the machine.
     */
    private function assertKey(#[SensitiveParameter] string $key): void
    {
        $digest = self::digestOf($key);
        $accepted = $this->key_digest->filter(hash_equals(?, $digest));

        if ($accepted->isEmpty()) {
            throw MachineRefused::keyRefused();
        }
    }

    /**
     * Refuses a line that has expired, been used or belongs to another machine.
     */
    private function assertAcceptsCode(#[SensitiveParameter] string $code): void
    {
        if (! $this->hasDigestOf($code)) {
            throw MachineRefused::lineExpired();
        }
    }

    /**
     * Serializes name choices for this owner and refuses a name already in use.
     */
    private function assertNameAvailable(string $name): void
    {
        if (in_array(strtolower($name), self::RESERVED_NAMES, true)) {
            throw MachineRefused::nameTaken();
        }

        if (self::query()->forActorId($this->actor_id)->where('name', $name)->exists()) {
            throw MachineRefused::nameTaken();
        }
    }

    // ----------[ Scopes ]----------

    /**
     * Limits results to machines that completed their connection.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function connected(Builder $query): void
    {
        $query->whereNotNull('key_digest');
    }

    /**
     * Limits results to machines whose line was not used yet and still can be.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function waitingOnLine(Builder $query): void
    {
        $query->whereNotNull('code_digest')->where('code_expires_at', '>', now());
    }

    /**
     * Limits results to machines with a current lease that is not contested.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function takingWork(Builder $query): void
    {
        $time = now();

        $query->where('seen_until', '>', $time)->where(static function (Builder $lease) use ($time): void {
            $lease->whereNull('duplicate_until')->orWhere('duplicate_until', '<=', $time);
        });
    }

    /**
     * Limits results to workers last seen ten minutes ago or longer.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function quietForAWhile(Builder $query): void
    {
        $until = now()->subMinutes(self::WAIT_MINUTES - self::ONLINE_MINUTES);

        $query->where('seen_until', '<=', $until);
    }

    /**
     * Limits results to a machine that can still use this line.
     *
     * @param  Builder<static>  $query
     * @param  string  $code
     */
    #[Scope]
    protected function withOpenCode(Builder $query, #[SensitiveParameter] string $code): void
    {
        $digest = self::digestOf($code);

        $query->where('code_digest', $digest)->where('code_expires_at', '>', now());
    }
}
