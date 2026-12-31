<?php

declare(strict_types=1);

namespace Domain\Machines\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Secrets\Concerns\HoldsOneTimeCode;
use Domain\Machines\Data\EnrollMachineData;
use Domain\Machines\Dto\LineDraft;
use Domain\Machines\Enums\EnrollOutcome;
use Domain\Machines\Events\MachineEvent;
use Domain\Machines\Events\MachineLineChanged;
use Domain\Machines\Exceptions\MachineRefused;
use Domain\Machines\Resources\MachineOfferResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * A line for Runs processes: good for five minutes and one first meeting.
 *
 * @property string $id
 * @property string $actor_id
 * @property ClearableOption<string> $machine_id
 * @property ClearableOption<string> $code_digest
 * @property Carbon $code_expires_at
 * @property string $script
 * @property string $program_version
 * @property string $address
 * @property ClearableOption<string> $pin
 * @property ClearableOption<string> $key_digest
 * @property ClearableOption<string> $name
 * @property ClearableOption<int> $places
 * @property ClearableOption<int> $memory_bytes
 * @property ClearableOption<int> $disk_bytes
 * @property ClearableOption<string> $door
 * @property ClearableOption<string> $caller
 * @property ClearableOption<string> $requested_at
 * @property ClearableOption<string> $settled_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int $protocol
 *
 * @method static \App\Engine\Domains\ModelQuery<static> ended()
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forCode(string $code)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> open()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('machine_offers')]
#[ReloadSignal(MachineEvent::class)]
final class MachineOffer extends RootModel
{
    use BelongsToOneActor;
    use HoldsOneTimeCode;

    private const int CODE_MINUTES = 5;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'code_digest' => Option::NONE,
        'machine_id' => Option::NONE,
        'pin' => Option::NONE,
        'key_digest' => Option::NONE,
        'name' => Option::NONE,
        'places' => Option::NONE,
        'memory_bytes' => Option::NONE,
        'disk_bytes' => Option::NONE,
        'door' => Option::NONE,
        'caller' => Option::NONE,
        'requested_at' => Option::NONE,
        'settled_at' => Option::NONE,
        'protocol' => 1,
    ];

    /**
     * What proves the line and the machine, which no other part of the journal reads.
     *
     * @var list<string>
     */
    protected $hidden = ['code_digest', 'code_expires_at', 'script', 'address', 'pin', 'key_digest'];

    /**
     * @column code_digest \App\Engine\Options\ClearableOption<string>
     * @column machine_id \App\Engine\Options\ClearableOption<string>
     * @column pin \App\Engine\Options\ClearableOption<string>
     * @column key_digest \App\Engine\Options\ClearableOption<string>
     * @column name \App\Engine\Options\ClearableOption<string>
     * @column places \App\Engine\Options\ClearableOption<int>
     * @column memory_bytes \App\Engine\Options\ClearableOption<int>
     * @column disk_bytes \App\Engine\Options\ClearableOption<int>
     * @column door \App\Engine\Options\ClearableOption<string>
     * @column caller \App\Engine\Options\ClearableOption<string>
     * @column requested_at \App\Engine\Options\ClearableOption<string>
     * @column settled_at \App\Engine\Options\ClearableOption<string>
     *
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'code_expires_at' => 'datetime',
            'protocol' => 'integer',
            'code_digest' => ClearableOption::class,
            'machine_id' => ClearableOption::class,
            'pin' => ClearableOption::class,
            'key_digest' => ClearableOption::class,
            'name' => ClearableOption::class,
            'places' => ClearableOption::class,
            'memory_bytes' => ClearableOption::class,
            'disk_bytes' => ClearableOption::class,
            'door' => ClearableOption::class,
            'caller' => ClearableOption::class,
            'requested_at' => ClearableOption::class,
            'settled_at' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Opens a line of the owner, for the machine they have or for a new one.
     *
     * @param  Actor  $owner
     * @param  Option<Machine>  $machine
     * @param  LineDraft  $draft
     * @return self
     */
    public static function create(Actor $owner, Option $machine, LineDraft $draft): self
    {
        $offer = new self();

        $offer->setActor($owner);

        foreach ($machine as $known) {
            $known->assertOwnedBy($owner);

            $offer->machine_id = $known->id;
        }

        $offer->id = $draft->id;
        $offer->script = $draft->script;
        $offer->program_version = $draft->programVersion;
        $offer->address = $draft->address;

        foreach ($draft->pin as $pin) {
            $offer->pin = $pin;
        }

        $offer->code_expires_at = now()->addMinutes(self::CODE_MINUTES)->startOfSecond();

        $code = $offer->codeValue();

        $offer->code_digest = self::digestOf($code);

        $offer->save();

        $offer->raise(new MachineLineChanged($offer->lineSubject(), $offer->actor_id));

        return $offer;
    }

    // ----------[ Mutations ]----------

    /**
     * Keeps the first request on the line; the same key may say it again, another is refused.
     */
    public function request(EnrollMachineData $data): EnrollOutcome
    {
        if (! $this->isWaitingOnCode()) {
            return EnrollOutcome::NoLine;
        }

        foreach ($this->key_digest as $known) {
            if ($data->isOfKey($known)) {
                return EnrollOutcome::Taken;
            }

            return EnrollOutcome::LineTaken;
        }

        $this->key_digest = $data->key;
        $this->name = $data->name;
        $this->places = $data->places;
        $this->memory_bytes = $data->memoryBytes;
        $this->disk_bytes = $data->diskBytes;
        $this->door = $data->door;
        $this->caller = $data->caller;
        $this->protocol = $data->protocol;
        $this->requested_at = now()->toIso8601String();

        $this->save();

        $this->raise(new MachineLineChanged($this->lineSubject(), $this->actor_id));

        return EnrollOutcome::Taken;
    }

    /**
     * Ends the line with the machine that got its right.
     */
    public function settle(Machine $machine): void
    {
        $this->machine_id = $machine->id;
        $this->settled_at = now()->toIso8601String();

        $this->save();

        $this->raise(new MachineLineChanged($this->lineSubject(), $this->actor_id));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether a machine can still meet the journal with this line.
     */
    #[Override]
    protected function isWaitingOnCode(): bool
    {
        return $this->settled_at->isEmpty() && $this->pendingCode()->isOpen();
    }

    /**
     * Whether a machine already met the journal with this line.
     */
    public function isUsed(): bool
    {
        return $this->settled_at->isDefined() || $this->key_digest->isDefined();
    }

    /**
     * Whether the minutes of this line are over.
     */
    public function isExpired(): bool
    {
        return $this->code_expires_at->isPast();
    }

    // ----------[ Getters ]----------

    /**
     * The machine the line is for, or the line itself while it has none.
     */
    private function lineSubject(): string
    {
        return $this->machine_id->getOrElse($this->id);
    }

    /**
     * The machine a yes to this key gave its right; none while there was no such yes.
     *
     * @param  string  $key
     * @return Option<string>
     */
    public function approvedWith(string $key): Option
    {
        return Option::when($this->isApprovedFor($key), fn (): string => $this->machine_id->get());
    }

    // ----------[ Internals ]----------

    /**
     * Whether the offer is settled and was made for the key.
     */
    private function isApprovedFor(string $key): bool
    {
        return $this->settled_at->isDefined() && $this->key_digest->filter(hash_equals(?, $key))->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): MachineOfferResource
    {
        return MachineOfferResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a yes after the time, without a request, or for another key than the one the line has.
     */
    public function assertApprovable(string $key): void
    {
        if (! $this->isWaitingOnCode()) {
            throw MachineRefused::lineExpired();
        }

        if ($this->key_digest->filter(hash_equals(?, $key))->isEmpty()) {
            throw MachineRefused::requestChanged();
        }
    }

    // ----------[ Scopes ]----------

    /**
     * Limits results to lines no machine was allowed with that still run.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNull('settled_at')->where('code_expires_at', '>', now());
    }

    /**
     * Limits results to the line that gave out the code.
     *
     * @param  Builder<static>  $query
     * @param  string  $code
     */
    #[Scope]
    protected function forCode(Builder $query, string $code): void
    {
        $query->where('code_digest', self::digestOf($code));
    }

    /**
     * Limits results to lines that are answered or out of time.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function ended(Builder $query): void
    {
        $query->where(static function (Builder $either): void {
            $either->whereNotNull('settled_at')->orWhere('code_expires_at', '<=', now());
        });
    }
}
