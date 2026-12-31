<?php

declare(strict_types=1);

namespace Domain\Machines\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\RootModel;
use App\Engine\Machine\MachineShares;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Secrets\Concerns\HoldsOneTimeCode;
use App\Http\Support\SizeWords;
use Domain\Machines\Data\ApproveMachineData;
use Domain\Machines\Data\ApproveRoomData;
use Domain\Machines\Data\ChangeMachineLimitData;
use Domain\Machines\Data\ConnectMachineData;
use Domain\Machines\Data\MachineConnectionData;
use Domain\Machines\Data\MachineGoneData;
use Domain\Machines\Data\MachineRoomData;
use Domain\Machines\Data\MachineRoomReportData;
use Domain\Machines\Data\MachineStateData;
use Domain\Machines\Data\ProgramRefusedData;
use Domain\Machines\Data\RenameMachineData;
use Domain\Machines\Enums\MachineLogType;
use Domain\Machines\Enums\MachineRight;
use Domain\Machines\Enums\MachineStatus;
use Domain\Machines\Events\MachineConnectionChanged;
use Domain\Machines\Events\MachineEvent;
use Domain\Machines\Events\MachineLineChanged;
use Domain\Machines\Events\MachineRemoved;
use Domain\Machines\Events\MachineRenamed;
use Domain\Machines\Events\MachineRightsChanged;
use Domain\Machines\Events\MachineRoomChanged;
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
 * @property ClearableOption<string> $process_key_digest
 * @property ClearableOption<string> $process_meeting_id
 * @property ClearableOption<string> $process_allowed_at
 * @property ClearableOption<int> $allowed_places
 * @property ClearableOption<int> $allowed_memory_bytes
 * @property ClearableOption<int> $allowed_disk_bytes
 * @property ClearableOption<string> $connected_at
 * @property ClearableOption<string> $connected_from
 * @property ClearableOption<string> $connected_door
 * @property ClearableOption<string> $gone_at
 * @property ClearableOption<string> $twice_at
 * @property ClearableOption<string> $program_version
 * @property ClearableOption<int> $protocol
 * @property ClearableOption<string> $system
 * @property ClearableOption<string> $docker
 * @property ClearableOption<string> $update_refused
 * @property int $events_from
 * @property ClearableOption<int> $approved_places
 * @property ClearableOption<int> $approved_memory_bytes
 * @property ClearableOption<int> $approved_disk_bytes
 * @property bool $is_attended
 * @property bool $allows_by_itself
 * @property int $free_memory_bytes
 * @property int $free_disk_bytes
 * @property bool $is_clock_off
 *
 * @method static \App\Engine\Domains\ModelQuery<static> connected()
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> justGoneQuiet()
 * @method static \App\Engine\Domains\ModelQuery<static> known()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> quietForAWhile()
 * @method static \App\Engine\Domains\ModelQuery<static> runningProcesses()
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

    /**
     * The most characters the reason of a refused update has.
     */
    /**
     * The most runs a machine that somebody works at has at once.
     */
    private const int PERSONAL_PLACES_LIMIT = 2;

    private const int MOST_CLOCK_DIFFERENCE_SECONDS = 120;

    private const int REASON_CHARACTERS_LIMIT = 200;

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
        'drivers' => '[]',
        'memory_megabytes' => 0,
        'free_memory_megabytes' => 0,
        'free_disk_megabytes' => 0,
        'events_from' => 0,
        'process_key_digest' => Option::NONE,
        'process_meeting_id' => Option::NONE,
        'process_allowed_at' => Option::NONE,
        'allowed_places' => Option::NONE,
        'allowed_memory_bytes' => Option::NONE,
        'allowed_disk_bytes' => Option::NONE,
        'approved_places' => Option::NONE,
        'approved_memory_bytes' => Option::NONE,
        'approved_disk_bytes' => Option::NONE,
        'is_attended' => true,
        'allows_by_itself' => false,
        'free_memory_bytes' => 0,
        'free_disk_bytes' => 0,
        'is_clock_off' => false,
        'connected_at' => Option::NONE,
        'connected_from' => Option::NONE,
        'connected_door' => Option::NONE,
        'gone_at' => Option::NONE,
        'twice_at' => Option::NONE,
        'program_version' => Option::NONE,
        'protocol' => Option::NONE,
        'system' => Option::NONE,
        'docker' => Option::NONE,
        'update_refused' => Option::NONE,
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
        'process_key_digest',
        'process_meeting_id',
        'process_allowed_at',
        'allowed_places',
        'allowed_memory_bytes',
        'allowed_disk_bytes',
        'approved_places',
        'approved_memory_bytes',
        'approved_disk_bytes',
        'is_attended',
        'allows_by_itself',
        'free_memory_bytes',
        'free_disk_bytes',
        'is_clock_off',
        'connected_at',
        'connected_from',
        'connected_door',
        'gone_at',
        'twice_at',
        'program_version',
        'protocol',
        'system',
        'docker',
        'update_refused',
        'events_from',
    ];

    /**
     * The machine fields that carry optional values, dates and reported resources.
     *
     * @column process_key_digest \App\Engine\Options\ClearableOption<string>
     * @column process_meeting_id \App\Engine\Options\ClearableOption<string>
     * @column process_allowed_at \App\Engine\Options\ClearableOption<string>
     * @column allowed_places \App\Engine\Options\ClearableOption<int>
     * @column allowed_memory_bytes \App\Engine\Options\ClearableOption<int>
     * @column allowed_disk_bytes \App\Engine\Options\ClearableOption<int>
     * @column approved_places \App\Engine\Options\ClearableOption<int>
     * @column approved_memory_bytes \App\Engine\Options\ClearableOption<int>
     * @column approved_disk_bytes \App\Engine\Options\ClearableOption<int>
     * @column connected_at \App\Engine\Options\ClearableOption<string>
     * @column connected_from \App\Engine\Options\ClearableOption<string>
     * @column connected_door \App\Engine\Options\ClearableOption<string>
     * @column gone_at \App\Engine\Options\ClearableOption<string>
     * @column twice_at \App\Engine\Options\ClearableOption<string>
     * @column program_version \App\Engine\Options\ClearableOption<string>
     * @column protocol \App\Engine\Options\ClearableOption<int>
     * @column system \App\Engine\Options\ClearableOption<string>
     * @column docker \App\Engine\Options\ClearableOption<string>
     * @column update_refused \App\Engine\Options\ClearableOption<string>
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
            'process_key_digest' => ClearableOption::class,
            'process_meeting_id' => ClearableOption::class,
            'process_allowed_at' => ClearableOption::class,
            'allowed_places' => ClearableOption::class,
            'allowed_memory_bytes' => ClearableOption::class,
            'allowed_disk_bytes' => ClearableOption::class,
            'approved_places' => ClearableOption::class,
            'approved_memory_bytes' => ClearableOption::class,
            'approved_disk_bytes' => ClearableOption::class,
            'is_attended' => 'boolean',
            'allows_by_itself' => 'boolean',
            'free_memory_bytes' => 'integer',
            'free_disk_bytes' => 'integer',
            'is_clock_off' => 'boolean',
            'connected_at' => ClearableOption::class,
            'connected_from' => ClearableOption::class,
            'connected_door' => ClearableOption::class,
            'gone_at' => ClearableOption::class,
            'twice_at' => ClearableOption::class,
            'program_version' => ClearableOption::class,
            'protocol' => ClearableOption::class,
            'system' => ClearableOption::class,
            'docker' => ClearableOption::class,
            'update_refused' => ClearableOption::class,
            'events_from' => 'integer',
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

        $machine->raise(new MachineLineChanged($machine->id, $machine->actor_id));

        return $machine;
    }

    /**
     * The machine of a line that was made for a new one, by the name its request gave. It has no old key, so the way of
     * Hosts agents never takes it.
     */
    public static function createFor(Actor $owner, MachineOffer $offer, ApproveMachineData $data): self
    {
        $offer->assertApprovable($data->key);

        $machine = new self();

        $machine->setActor($owner);

        $machine->id = $machine->newUniqueId();
        $machine->code_expires_at = now()->startOfSecond();

        $name = $offer->name->get();

        $machine->assertNameAvailable($name);

        $machine->name = $name;

        $machine->save();

        return $machine;
    }

    // ----------[ Mutations ]----------

    /**
     * Says that the old worker stopped reporting, so its open pages read the state again.
     */
    public function noteQuiet(): void
    {
        $this->raise(new MachineConnectionChanged($this->id, $this->actor_id));
    }

    /**
     * Gives the machine the right Runs processes with the key and the limits of the line's request.
     */
    public function allowProcesses(MachineOffer $offer, ApproveMachineData $data): void
    {
        $offer->assertApprovable($data->key);

        $key = $offer->key_digest->get();

        $this->assertProcessKeyFree($key);

        $this->process_key_digest = $key;
        $this->process_meeting_id = $offer->id;
        $this->process_allowed_at = now()->startOfSecond()->toIso8601String();
        // The protocol its line named, so the first yes names the owner to a program that reads that.
        $this->protocol = $offer->protocol;
        $this->allowed_places = $offer->places->get();
        $this->allowed_memory_bytes = $offer->memory_bytes->get();
        $this->allowed_disk_bytes = $offer->disk_bytes->get();
        $this->approved_places = $offer->places->get();
        $this->approved_memory_bytes = $offer->memory_bytes->get();
        $this->approved_disk_bytes = $offer->disk_bytes->get();
        $this->events_from = 0;

        foreach (['connected_at', 'connected_from', 'connected_door', 'gone_at', 'twice_at'] as $column) {
            $this->getAttribute($column)->clear();
        }

        $this->save();

        $this->raise(new MachineRightsChanged($this->id, $this->actor_id));
    }

    /**
     * Opens a line for Hosts agents on this machine, for five minutes.
     */
    public function offerAgain(Actor $owner): void
    {
        $this->assertOwnedBy($owner);

        $this->code_expires_at = now()->addMinutes(self::CODE_MINUTES)->startOfSecond();

        $code = $this->codeValue();

        $this->code_digest = self::digestOf($code);

        $this->save();

        $this->raise(new MachineLineChanged($this->id, $this->actor_id));
    }

    /**
     * Keeps what the machine sent about itself when it connected.
     */
    public function connectedThrough(MachineConnectionData $data): void
    {
        $this->connected_at = now()->toIso8601String();
        $this->connected_from = $data->caller;
        $this->connected_door = $data->door;
        $this->program_version = $data->version;
        $this->protocol = $data->protocol;
        $this->system = $data->system;
        $this->docker = $data->docker;
        $this->allowed_places = $data->places;
        $this->allowed_memory_bytes = $data->memoryBytes;
        $this->allowed_disk_bytes = $data->diskBytes;
        $this->is_attended = $data->attended->getOrElse(true);
        $this->allows_by_itself = $data->byItself->getOrElse(false);

        $heardAt = $data->heardAt->getOrElse(now()->getTimestamp());

        $this->is_clock_off = $data->clock->filter(self::isFarOff(?, $heardAt))->isDefined();

        $this->gone_at->clear();
        $this->update_refused->clear();

        foreach ($data->updateRefused as $reason) {
            $this->update_refused = $reason;
        }

        $this->save();

        $this->raise(new MachineConnectionChanged($this->id, $this->actor_id));
    }

    /**
     * Keeps why the program did not take a newer one.
     */
    public function refusedProgram(ProgramRefusedData $refusal): void
    {
        $kept = mb_substr($refusal->reason, 0, self::REASON_CHARACTERS_LIMIT);

        if ($this->update_refused->select($kept)->isDefined()) {
            return;
        }

        $this->update_refused = $kept;

        $this->save();

        $this->raise(new MachineConnectionChanged($this->id, $this->actor_id));
    }

    /**
     * Keeps the room of an event, unless one of its number or a later one was kept.
     */
    public function reportRoom(MachineRoomReportData $data): void
    {
        if ($data->number < $this->events_from) {
            return;
        }

        $isNews = $this->isNewsOfRoom($data);

        if ($this->isClockSetRightBy($data)) {
            $this->is_clock_off = false;
        }

        $this->events_from = $data->number + 1;
        $this->allowed_places = $data->places;
        $this->docker = $data->docker;

        // A program of protocol 1 names what it allows in place of what is free.
        if ($this->protocol->getOrElse(1) >= 2) {
            $this->free_memory_bytes = $data->freeMemoryBytes;
            $this->free_disk_bytes = $data->freeDiskBytes;
        }

        $this->save();

        if ($isNews) {
            $this->raise(new MachineRoomChanged($this->id, $this->actor_id));
        }
    }

    /**
     * Whether the event changes something of the room the record holds.
     */
    private function isNewsOfRoom(MachineRoomReportData $data): bool
    {
        return ! $this->hasRoom($data) || $this->isClockSetRightBy($data);
    }

    /**
     * Whether the event shows a good clock for a machine whose clock was off.
     */
    private function isClockSetRightBy(MachineRoomReportData $data): bool
    {
        return $this->is_clock_off && self::showsGoodClock($data);
    }

    /**
     * Raises what was approved to what the machine reports now, refused when it reports something else than its owner saw.
     */
    public function approveMoreRoom(Actor $actor, ApproveRoomData $seen): void
    {
        $this->assertOwnedBy($actor);

        if (! $this->isAsShown($seen)) {
            throw MachineRefused::roomChanged();
        }

        $this->approved_places = $seen->places;
        $this->approved_memory_bytes = $seen->memoryBytes;
        $this->approved_disk_bytes = $seen->diskBytes;

        $this->save();

        $this->raise(new MachineRoomChanged($this->id, $this->actor_id));
    }

    /**
     * Keeps when a second program knocked with the key of the machine.
     */
    public function sawTwice(): void
    {
        $this->twice_at = now()->toIso8601String();

        $this->save();

        $this->raise(new MachineConnectionChanged($this->id, $this->actor_id));
    }

    /**
     * Keeps since when the machine is without its connection.
     */
    public function lost(MachineGoneData $gone): void
    {
        $this->gone_at = Carbon::createFromTimestamp($gone->at)->toIso8601String();

        $this->save();

        $this->raise(new MachineConnectionChanged($this->id, $this->actor_id));
    }

    /**
     * Ends the key of one right, so nothing that shows it is let in again.
     */
    public function stop(Actor $actor, MachineRight $right): void
    {
        $this->assertOwnedBy($actor);

        $columns = $right->is(MachineRight::HostsAgents)
            ? ['key_digest', 'code_digest', 'seen_until', 'worker_id', 'duplicate_until']
            : [
                'process_key_digest',
                'process_meeting_id',
                'process_allowed_at',
                'approved_places',
                'approved_memory_bytes',
                'approved_disk_bytes',
                'connected_at',
                'connected_from',
                'connected_door',
                'gone_at',
                'twice_at',
            ];

        foreach ($columns as $column) {
            $this->getAttribute($column)->clear();
        }

        $this->save();

        $this->raise(new MachineRightsChanged($this->id, $this->actor_id));
    }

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

        $this->raise(new MachineRightsChanged($this->id, $this->actor_id));
    }

    /**
     * Gives the machine another name.
     */
    public function rename(RenameMachineData $data): void
    {
        $this->assertNameAvailable($data->name);

        $this->fillFromData($data);

        $this->save();

        $this->raise(new MachineRenamed($this->id, $this->actor_id));
    }

    /**
     * Revokes the machine's key and removes its entry from Settings.
     */
    public function remove(): void
    {
        $this->delete();

        $this->raise(new MachineRemoved($this->id, $this->actor_id));
    }

    /**
     * Saves the limit chosen by the machine's owner.
     */
    public function changeLimit(ChangeMachineLimitData $data): void
    {
        $this->fillFromData($data);

        $this->save();

        $this->raise(new MachineRoomChanged($this->id, $this->actor_id));
    }

    /**
     * Updates the lease and resources of the worker that has the machine's key.
     */
    public function report(MachineStateData $reading, #[SensitiveParameter] string $key): void
    {
        $this->assertKey($key);

        $before = $this->status();
        $roomBefore = $this->reportedRoom();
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
            $this->raise(new MachineConnectionChanged($this->id, $this->actor_id));
        } elseif ($roomBefore !== $this->reportedRoom()) {
            $this->raise(new MachineRoomChanged($this->id, $this->actor_id));
        }
    }

    /**
     * What the screen shows of a report: free memory as written and the agents allowed at once.
     */
    private function reportedRoom(): string
    {
        $memory = SizeWords::of($this->free_memory_megabytes * MachineShares::MEGABYTE);

        return $memory.' '.$this->memory_megabytes.' '.$this->agents_at_once->getOrElse(0);
    }

    /**
     * Keeps the room of the machine for this read, from what is taken and waits on it now.
     */
    public function keepRoom(int $placesTaken, int $waitingProcesses): void
    {
        $default = max(1, intdiv($this->memory_megabytes, self::MEMORY_PER_AGENT_MEGABYTES));
        $agentsAtOnce = $this->agents_at_once->getOrElse($default);

        $room = MachineRoomData::from([
            'agents' => $placesTaken,
            'agentsAtOnce' => $agentsAtOnce,
            'freeMemoryMegabytes' => $this->free_memory_megabytes,
            'waitingProcesses' => $waitingProcesses,
        ]);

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

    /**
     * Whether the last report of the connection service shows this machine as connected.
     */
    public function isConnectedToService(): bool
    {
        return $this->connected_at->isDefined() && $this->gone_at->isEmpty();
    }

    /**
     * Whether it is connected, runs processes and its program is older than this version.
     */
    public function needsProgram(string $version): bool
    {
        return $this->process_key_digest->isDefined()
            && $this->isConnectedToService()
            && $this->system->isDefined()
            && $this->program_version->filter(
                static fn (string $running): bool => version_compare($running, $version, '<'),
            )->isDefined();
    }

    /**
     * Whether removing it now leaves its program behind, as it runs processes and is not connected.
     */
    public function isLeftBehind(): bool
    {
        return $this->process_key_digest->isDefined() && ! $this->isConnectedNow();
    }

    /**
     * Whether the machine reports more places, memory or disk than its owner approved.
     */
    public function asksMoreRoom(): bool
    {
        return $this->allowed_places->getOrElse(0) > $this->approved_places->getOrElse(0)
            || $this->allowed_memory_bytes->getOrElse(0) > $this->approved_memory_bytes->getOrElse(0)
            || $this->allowed_disk_bytes->getOrElse(0) > $this->approved_disk_bytes->getOrElse(0);
    }

    /**
     * Whether a time told by the machine is more than two minutes from when the journal got it.
     */
    private static function isFarOff(int $clock, int $heardAt): bool
    {
        return abs($clock - $heardAt) > self::MOST_CLOCK_DIFFERENCE_SECONDS;
    }

    /**
     * Whether the event shows a clock that is right. One that waited on the machine shows nothing, so no event marks a
     * clock as off.
     */
    private static function showsGoodClock(MachineRoomReportData $data): bool
    {
        foreach ($data->at as $at) {
            foreach ($data->heardAt as $heardAt) {
                return ! self::isFarOff($at, $heardAt);
            }
        }

        return false;
    }

    /**
     * Whether its connection is up, as far as a service heard in the last minutes told.
     */
    public function isConnectedNow(): bool
    {
        return $this->isConnectedToService()
            && MachineKeys::kept()->filter(static fn (MachineKeys $keys): bool => $keys->isServiceHeard())->isDefined();
    }

    /**
     * Whether a second program knocked with its key during the connection there is now.
     */
    public function isKnockedTwice(): bool
    {
        return $this->twice_at->isDefined() && $this->twice_at->get() >= $this->connected_at->getOrElse('');
    }

    // ----------[ Getters ]----------

    /**
     * How much the machine may run, in words; none while nothing is set.
     *
     * @return Option<string>
     */
    public function allowedLine(): Option
    {
        if ($this->is_clock_off) {
            return new Some(__('machines.clock_wrong'));
        }

        return $this->allowed_places->map(fn (): string => __('machines.allowed', [
            'places' => $this->shownPlaces(),
            'memory' => SizeWords::of($this->grantedMemoryBytes()),
            'disk' => SizeWords::of($this->grantedDiskBytes()),
        ]));
    }

    /**
     * The line with the two answers given at the machine added; only the line while the machine has not given them.
     */
    public function withAnswers(string $line): string
    {
        if ($this->connected_at->isEmpty() || $this->protocol->getOrElse(1) < 2) {
            return $line;
        }

        $attended = $this->is_attended ? __('machines.somebody_works') : __('machines.nobody_works');
        $tests = $this->allows_by_itself ? __('machines.tests_by_itself') : __('machines.tests_named_only');

        return __('machines.with_answers', [
            'line' => $line,
            'attended' => $attended,
            'tests' => $tests,
        ]);
    }

    /**
     * What the log keeps of the answers this hello turns around; nothing for a first one or one that carries none.
     *
     * @param  MachineConnectionData  $data
     * @return list<MachineLogType>
     */
    public function turnedAnswers(MachineConnectionData $data): array
    {
        if ($this->connected_at->isEmpty()) {
            return [];
        }

        $turned = [];

        foreach ($data->attended as $attended) {
            if ($attended !== $this->is_attended) {
                $turned[] = $attended ? MachineLogType::SomebodyWorks : MachineLogType::NobodyWorks;
            }
        }

        foreach ($data->byItself as $byItself) {
            if ($byItself !== $this->allows_by_itself) {
                $turned[] = $byItself ? MachineLogType::TakesByItself : MachineLogType::TakesNamedOnly;
            }
        }

        return $turned;
    }

    /**
     * How many runs it may have at once: what was approved, less what it reports, 2 at most on a personal machine and
     * none while its clock is off.
     */
    public function grantedPlaces(): int
    {
        if ($this->is_clock_off) {
            return 0;
        }

        $places = min($this->approved_places->getOrElse(0), $this->allowed_places->getOrElse(0));

        if ($this->is_attended) {
            return min($places, self::PERSONAL_PLACES_LIMIT);
        }

        return $places;
    }

    /**
     * The memory of each run: what was approved, or less when it reports less.
     */
    public function grantedMemoryBytes(): int
    {
        return min($this->approved_memory_bytes->getOrElse(0), $this->allowed_memory_bytes->getOrElse(0));
    }

    /**
     * The disk of its runs: what was approved, or less when it reports less.
     */
    public function grantedDiskBytes(): int
    {
        return min($this->approved_disk_bytes->getOrElse(0), $this->allowed_disk_bytes->getOrElse(0));
    }

    /**
     * The places as the page names them, with those a personal machine leaves unused.
     */
    private function shownPlaces(): string
    {
        $places = $this->grantedPlaces();
        // A personal machine keeps to its two places by its own report too, so the line names what was approved.
        $approved = $this->approved_places->getOrElse(0);

        if ($places === $approved && ! $this->isCappedAsPersonal()) {
            return __('machines.places', ['places' => $places]);
        }

        return __('machines.personal_places', [
            'places' => $places,
            'approved' => $approved,
        ]);
    }

    /**
     * Whether more places were approved than a personal machine uses.
     */
    private function isCappedAsPersonal(): bool
    {
        return $this->is_attended && $this->approved_places->getOrElse(0) > self::PERSONAL_PLACES_LIMIT;
    }

    /**
     * What the machine reports now, as the yes to it names it.
     *
     * @return array{places: int, memoryBytes: int, diskBytes: int}
     */
    public function reportedGrant(): array
    {
        return [
            'places' => $this->allowed_places->getOrElse(0),
            'memoryBytes' => $this->allowed_memory_bytes->getOrElse(0),
            'diskBytes' => $this->allowed_disk_bytes->getOrElse(0),
        ];
    }

    /**
     * The words for what it asks above what was approved.
     */
    public function moreRoomLine(): string
    {
        $grant = $this->reportedGrant();

        return __('machines.more_room', [
            'places' => $grant['places'],
            'memory' => SizeWords::of($grant['memoryBytes']),
            'disk' => SizeWords::of($grant['diskBytes']),
        ]);
    }

    /**
     * What keeps its agents apart, by its system; none while it named none.
     *
     * @return Option<string>
     */
    public function wallsNotice(): Option
    {
        return $this->system->map(static fn (string $system): string => str_starts_with($system, 'mac')
            ? __('machines.walls_virtual')
            : __('machines.walls_administrator'));
    }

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
     * Whether the machine still reports the room its owner saw.
     */
    private function isAsShown(ApproveRoomData $seen): bool
    {
        return $this->allowed_places->select($seen->places)->isDefined()
            && $this->allowed_memory_bytes->select($seen->memoryBytes)->isDefined()
            && $this->allowed_disk_bytes->select($seen->diskBytes)->isDefined();
    }

    /**
     * Whether the machine already allows the places and the Docker setting of the report.
     */
    private function hasRoom(MachineRoomReportData $data): bool
    {
        return $this->allowed_places->getOrElse(0) === $data->places
            && $this->docker->select($data->docker)->isDefined();
    }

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
     * Refuses an actor the machine is not of.
     */
    public function assertOwnedBy(Actor $actor): void
    {
        if ($this->actor_id !== $actor->actorId()) {
            throw MachineRefused::notYours();
        }
    }

    /**
     * Refuses a key another machine has.
     */
    private function assertProcessKeyFree(#[SensitiveParameter] string $digest): void
    {
        if (self::query()->where('process_key_digest', $digest)->whereKeyNot($this->id)->exists()) {
            throw MachineRefused::keyTaken();
        }
    }

    /**
     * Serializes name choices for this owner and refuses a name another of their machines has.
     */
    private function assertNameAvailable(string $name): void
    {
        if (in_array(strtolower($name), self::RESERVED_NAMES, true)) {
            throw MachineRefused::nameTaken();
        }

        $others = self::query()->forActorId($this->actor_id)->where('name', $name)->whereKeyNot($this->id);

        if ($others->exists()) {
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
     * Limits results to machines with either right, which the pages list.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function known(Builder $query): void
    {
        $query->where(static function (Builder $either): void {
            $either->whereNotNull('key_digest')->orWhereNotNull('process_key_digest');
        });
    }

    /**
     * Limits results to old workers whose lease ended in the last two minutes.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function justGoneQuiet(Builder $query): void
    {
        $query->whereBetween('seen_until', [now()->subMinutes(self::ONLINE_MINUTES), now()]);
    }

    /**
     * Limits results to machines with the right Runs processes.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function runningProcesses(Builder $query): void
    {
        $query->whereNotNull('process_key_digest');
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
