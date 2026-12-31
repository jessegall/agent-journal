<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Secrets\Concerns\HoldsOneTimeCode;
use App\Engine\SignIns\Dto\SignIn;
use App\Engine\SignIns\Dto\SignInDetails;
use App\Engine\SignIns\Enums\SignInOrigin;
use Carbon\CarbonInterface;
use Domain\JournalLinks\Data\TunnelReachData;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Enums\TunnelFault;
use Domain\JournalLinks\Enums\TunnelReach;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Events\JournalTunnelChanged;
use Domain\JournalLinks\Events\JournalTunnelEvent;
use Domain\JournalLinks\Resources\JournalTunnelResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Override;

/**
 * One service that can lead other journals to this one: the sign-in it is opened with, and how it is now. At most one
 * is chosen, and it is open unless it is turned off.
 *
 * @property string $id
 * @property string $provider
 * @property string $name
 * @property ClearableOption<string> $server
 * @property ClearableOption<string> $key_reference
 * @property bool $is_chosen
 * @property TunnelStatus $state
 * @property ClearableOption<string> $address
 * @property bool $is_address_kept
 * @property ClearableOption<string> $changed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $signer_actor_id
 * @property ClearableOption<string> $username
 * @property ClearableOption<string> $own_address
 * @property bool $is_key_shared
 * @property ClearableOption<string> $signed_in_at
 * @property bool $is_turned_on
 * @property ClearableOption<TunnelFault> $fault
 * @property bool $is_renamed
 * @property ClearableOption<string> $closed_at
 * @property ClearableOption<string> $owners_told_at
 * @property bool $is_service_on
 * @property SignInOrigin $origin
 * @property ClearableOption<string> $code_digest
 * @property Carbon $code_expires_at
 * @property ClearableOption<string> $code_actor_id
 * @property int $machine_number
 * @property ClearableOption<string> $printed_address
 * @property ClearableOption<string> $seen_at
 * @property ClearableOption<TunnelReach> $reach
 * @property ClearableOption<string> $checked_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> chosen()
 * @method static \App\Engine\Domains\ModelQuery<static> forProvider(string $provider)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> turnedOn()
 * @method static \App\Engine\Domains\ModelQuery<static> waitingOnCode(string $code)
 *
 * @mixin \Eloquent
 */
#[Table('journal_tunnels')]
#[ReloadSignal(JournalTunnelEvent::class)]
final class JournalTunnel extends RootModel
{
    use HoldsOneTimeCode;

    /**
     * How long the line that takes a sign-in over can be run.
     */
    private const int CODE_MINUTES = 10;

    /**
     * How many letters make the name of the tunnel one nobody else has.
     */
    private const int NAME_LETTERS = 12;

    /**
     * How long after its program was last seen a tunnel still counts as running.
     */
    private const int SEEN_SECONDS = 90;

    /**
     * How long a sighting stands before the next one is written.
     */
    private const int SIGHTING_SECONDS = 30;

    /**
     * How long an address that was reached stands before it is opened again.
     */
    private const int REACHED_SECONDS = 600;

    /**
     * How long any other answer of the address stands.
     */
    private const int UNREACHED_SECONDS = 60;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_chosen' => false,
        'is_turned_on' => true,
        'is_service_on' => true,
        'state' => TunnelStatus::Starting,
        'is_address_kept' => false,
        'is_key_shared' => true,
        'is_renamed' => false,
        'origin' => SignInOrigin::Form,
        'machine_number' => 1,
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'server' => ClearableOption::class,
            'key_reference' => ClearableOption::class,
            'is_chosen' => 'boolean',
            'is_turned_on' => 'boolean',
            'is_service_on' => 'boolean',
            'state' => TunnelStatus::class,
            'address' => ClearableOption::class,
            'is_address_kept' => 'boolean',
            'changed_at' => ClearableOption::class,
            'signer_actor_id' => ClearableOption::class,
            'username' => ClearableOption::class,
            'own_address' => ClearableOption::class,
            'is_key_shared' => 'boolean',
            'signed_in_at' => ClearableOption::class,
            'fault' => ClearableOption::asCast(TunnelFault::class),
            'is_renamed' => 'boolean',
            'closed_at' => ClearableOption::class,
            'owners_told_at' => ClearableOption::class,
            'origin' => SignInOrigin::class,
            'code_digest' => ClearableOption::class,
            'code_expires_at' => 'datetime',
            'code_actor_id' => ClearableOption::class,
            'machine_number' => 'integer',
            'printed_address' => ClearableOption::class,
            'seen_at' => ClearableOption::class,
            'reach' => ClearableOption::asCast(TunnelReach::class),
            'checked_at' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Every tunnel by the key of its service.
     *
     * @return Collection<string, self>
     */
    public static function byProvider(): Collection
    {
        return self::query()->get()->toBase()->keyBy('provider');
    }

    /**
     * The tunnel of the service, made when it is used for the first time. It keeps its name, so a service that takes a
     * name gives the same address each time.
     *
     * @param  string  $provider
     * @param  Option<string>  $id  the id a new tunnel gets
     * @return self
     */
    public static function of(string $provider, Option $id = new None()): self
    {
        foreach (self::query()->forProvider($provider)->option() as $known) {
            return $known;
        }

        $tunnel = new self();

        foreach ($id as $given) {
            $tunnel->id = $given;
        }

        $tunnel->provider = $provider;
        $tunnel->name = self::newName();
        $tunnel->code_expires_at = now();

        $tunnel->save();

        $tunnel->raise(new JournalTunnelChanged($tunnel->id));

        return $tunnel;
    }

    // ----------[ Mutations ]----------

    /**
     * Has the tunnel opened, anew when it was chosen already.
     */
    public function choose(): void
    {
        $this->is_chosen = true;
        $this->is_turned_on = true;
        $this->is_service_on = true;

        $this->startAnew();
    }

    /**
     * Has the tunnel closed, while it stays the one the journal uses.
     */
    public function turnOff(): void
    {
        $this->is_turned_on = false;

        $this->startAnew();
    }

    /**
     * Has the service offered for a tunnel again.
     */
    public function switchServiceOn(): void
    {
        $this->is_service_on = true;

        $this->save();

        $this->raise(new JournalTunnelChanged($this->id));
    }

    /**
     * Has the service offered no longer, which closes its tunnel. The sign-in stays.
     */
    public function switchServiceOff(): void
    {
        $this->is_service_on = false;

        if ($this->isUsed()) {
            $this->turnOff();

            return;
        }

        $this->save();

        $this->raise(new JournalTunnelChanged($this->id));
    }

    /**
     * Has the journal use another tunnel. The sign-in stays for the next time.
     */
    public function stopBeingChosen(): void
    {
        $this->is_chosen = false;

        $this->startAnew();
    }

    /**
     * Waits for the sign-in on that number of the machine, which the actor takes over there with a new code. A code
     * from before no longer works.
     */
    public function waitForMachine(Actor $actor, int $number): void
    {
        $this->code_expires_at = now()->addMinutes(self::CODE_MINUTES)->startOfSecond();
        $this->code_digest = self::digestOf($this->codeValue());
        $this->code_actor_id = $actor->actorId();
        $this->machine_number = $number;

        $this->save();

        $this->raise(new JournalTunnelChanged($this->id));
    }

    /**
     * Waits for no machine any more, so its code no longer works.
     */
    public function stopWaitingForMachine(): void
    {
        $this->clearCode();

        $this->save();

        $this->raise(new JournalTunnelChanged($this->id));
    }

    /**
     * Opens the tunnel with the sign-in of the actor from now on, whose key was sealed under the reference.
     */
    public function signIn(Actor $signer, string $keyReference, SignIn $signIn): void
    {
        $this->signer_actor_id = $signer->actorId();
        $this->key_reference = $keyReference;
        $this->is_key_shared = $signIn->isKeyShared;
        $this->username = $signIn->details->username;
        $this->server = $signIn->details->server;
        $this->own_address = $signIn->details->address;
        $this->signed_in_at = now();
        $this->origin = $signIn->origin;

        $this->clearCode();

        $this->startAnew();
    }

    /**
     * Closes the tunnel and forgets who signed in and with which key. It keeps its name, so the same account gets the
     * same address again.
     */
    public function signOut(): void
    {
        $this->clearAll(
            $this->signer_actor_id,
            $this->key_reference,
            $this->username,
            $this->server,
            $this->own_address,
            $this->signed_in_at,
        );

        $this->is_key_shared = true;
        $this->origin = SignInOrigin::Form;

        $this->clearCode();

        $this->startAnew();
    }

    /**
     * Keeps how the tunnel is by its program. An address it gives again after a new start counts as one that stays.
     */
    public function follow(TunnelReading $reading): void
    {
        foreach ($reading->address as $address) {
            $this->is_address_kept = $reading->isAddressKept || $this->isGivenAgain($address);
            $this->address = $address;
        }

        $this->fault = $reading->fault;

        if ($reading->state->isNot(TunnelStatus::Open)) {
            $this->clearAll($this->printed_address, $this->seen_at, $this->reach, $this->checked_at);
        } else {
            foreach ($reading->address as $address) {
                if (! $reading->isRemembered) {
                    if (! $this->printed_address->select($address)->isDefined()) {
                        $this->clearAll($this->reach, $this->checked_at);
                    }

                    $this->printed_address = $address;
                }
            }

            $this->seen_at = now();
        }

        if ($this->isNameTaken() && ! $this->is_renamed) {
            $this->is_renamed = true;
            $this->name = self::newName();

            $this->enter(TunnelStatus::Starting);

            return;
        }

        $this->enter($reading->state);
    }

    /**
     * Keeps that its program is alive now. Nothing that is shown changes by it, so no event follows.
     */
    public function noteSeen(): void
    {
        $this->seen_at = now();

        $this->save();
    }

    /**
     * Keeps what came back from the address, unless the tunnel has closed or moved since it was opened.
     */
    public function noteReach(TunnelReachData $data): void
    {
        $reach = $data->reach;

        if (! $this->isOpen() || $this->printed_address->select($data->address)->isEmpty()) {
            return;
        }

        $isNew = $this->reach->filter(static fn (TunnelReach $known): bool => $known->is($reach))->isEmpty();

        $this->reach = $reach;
        $this->checked_at = now();

        $this->save();

        if ($isNew) {
            $this->raise(new JournalTunnelChanged($this->id));
        }
    }

    /**
     * Keeps that the owners were notified of the closed tunnel, so it happens once.
     */
    public function noteOwnersNotified(): void
    {
        $this->owners_told_at = now();

        $this->save();

        $this->raise(new JournalTunnelChanged($this->id));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether someone signed in to the service.
     */
    public function isSignedIn(): bool
    {
        return $this->signed_in_at->isDefined();
    }

    /**
     * Whether its sign-in was taken over from the machine of a user, who goes on using it there.
     */
    public function isFromMachine(): bool
    {
        return $this->isSignedIn() && $this->origin->is(SignInOrigin::Machine);
    }

    /**
     * Whether its name belongs to someone else.
     */
    public function isNameTaken(): bool
    {
        return $this->fault
            ->filter(static fn (TunnelFault $fault): bool => $fault->is(TunnelFault::NameTaken))
            ->isDefined();
    }

    /**
     * Whether the sign-in is of another account than the one the journal is reached with now.
     */
    public function isOtherAccount(SignIn $signIn): bool
    {
        $details = $signIn->details;

        return $this->is_chosen && $this->isSignedIn()
            && (! $this->username->isSameAs($details->username) || ! $this->server->isSameAs($details->server));
    }

    /**
     * Whether someone else holds its name or has its address open.
     */
    public function isAddressTaken(): bool
    {
        return $this->is_renamed || $this->fault
            ->filter(
                static fn (TunnelFault $fault): bool => $fault->isOneOf(TunnelFault::NameTaken, TunnelFault::InUse),
            )
            ->isDefined();
    }

    /**
     * Whether other journals ever reached this one through it.
     */
    public function hasAddress(): bool
    {
        return $this->address->isDefined();
    }

    /**
     * Whether the reading gives it another address than the one it had.
     */
    public function isMovedBy(TunnelReading $reading): bool
    {
        return $this->hasAddress()
            && $reading->address->isDefined()
            && ! $reading->address->isSameAs($this->address);
    }

    /**
     * Whether it is closed at least since the time.
     */
    public function isClosedSince(CarbonInterface $time): bool
    {
        return $this->closed_at->filter($time->gte(?))->isDefined();
    }

    /**
     * Whether it only opens again once the user signs in.
     */
    public function needsUser(): bool
    {
        return $this->state->is(TunnelStatus::Refused);
    }

    /**
     * Whether it is to be open.
     */
    public function isUsed(): bool
    {
        return $this->is_chosen && $this->is_turned_on;
    }

    /**
     * Whether other journals reach this one through it now.
     */
    public function isOpen(): bool
    {
        return $this->isUsed() && $this->state->is(TunnelStatus::Open) && $this->printed_address->isDefined();
    }

    /**
     * Whether the tunnel is otherwise than its program shows.
     */
    public function differsFrom(TunnelReading $reading): bool
    {
        $address = $reading->address->orElse($this->address);

        return $reading->state->isNot($this->state)
            || $this->isNewlyPrinted($reading)
            || ! $address->isSameAs($this->address)
            || ! $reading->fault->isSameAs($this->fault);
    }

    /**
     * Whether it is newly printed.
     */
    private function isNewlyPrinted(TunnelReading $reading): bool
    {
        return ! $reading->isRemembered
            && $reading->address->isDefined()
            && ! $reading->address->isSameAs($this->printed_address);
    }

    /**
     * Whether its program is due to be noted as alive again.
     */
    public function isSightingDue(): bool
    {
        return $this->seen_at
            ->filter(static fn (string $at): bool => Carbon::parse($at)->addSeconds(self::SIGHTING_SECONDS)->isFuture())
            ->isEmpty();
    }

    /**
     * Whether the public address is due to be opened again.
     */
    public function isReachDue(): bool
    {
        $seconds = $this->reach->filter(static fn (TunnelReach $reach): bool => $reach->is(TunnelReach::Reached))
            ->isDefined() ? self::REACHED_SECONDS : self::UNREACHED_SECONDS;

        return $this->checked_at
            ->filter(static fn (string $at): bool => Carbon::parse($at)->addSeconds($seconds)->isFuture())
            ->isEmpty();
    }

    /**
     * Whether a link with the address may stop working: the service gave another one before, or gave only one so far.
     */
    public function isAddressTemporary(): bool
    {
        return ! $this->is_address_kept;
    }

    // ----------[ Getters ]----------

    /**
     * The name of the time it has been closed now, such as for telling of it once; none while it is open.
     *
     * @return Option<string>
     */
    public function closedOccurrence(): Option
    {
        return $this->closed_at->map(fn (string $closedAt): string => "closed-tunnel.{$this->id}.{$closedAt}");
    }

    /**
     * Why the tunnel is closed, as the user reads it, with the name of the service.
     */
    public function reasonClosed(string $service): string
    {
        return $this->fault
            ->map(static fn (TunnelFault $fault): string => $fault->label($service))
            ->getOrElse(__('journal-links.tunnel.refused', ['service' => $service]));
    }

    /**
     * What may be shown of the sign-in.
     */
    public function signInDetails(): SignInDetails
    {
        return new SignInDetails($this->username, $this->server, $this->own_address);
    }

    /**
     * The part that failed when the open tunnel's address was opened last; none while nothing did.
     *
     * @return Option<TunnelReach>
     */
    public function failedReach(): Option
    {
        return $this->reach->filter(fn (TunnelReach $reach): bool => $this->isOpen() && $reach->isFailure());
    }

    /**
     * The address other journals reach this one at now; none while the tunnel is not open.
     *
     * @return Option<string>
     */
    public function openAddress(): Option
    {
        $isSeen = $this->seen_at
            ->filter(static fn (string $at): bool => Carbon::parse($at)->addSeconds(self::SEEN_SECONDS)->isFuture())
            ->isDefined();

        return $this->printed_address->filter(fn (): bool => $this->isOpen() && $isSeen);
    }

    /**
     * The address a link can be made with now: that of a tunnel that is chosen, switched on, signed in to and open,
     * whose program was seen of late and printed the address in this run. A name remembered from before is none.
     *
     * @return Option<string>
     */
    public function servingAddress(): Option
    {
        if (! $this->isServing()) {
            return new None();
        }

        return $this->printed_address;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): JournalTunnelResource
    {
        return JournalTunnelResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * Whether the tunnel is chosen, switched on, signed in to and open, with its program seen of late.
     */
    private function isServing(): bool
    {
        return $this->isOpen() && $this->is_service_on && $this->isSignedIn() && $this->isSeenOfLate();
    }

    /**
     * Whether its program was seen of late.
     */
    private function isSeenOfLate(): bool
    {
        return $this->seen_at
            ->filter(static fn (string $at): bool => Carbon::parse($at)->addSeconds(self::SEEN_SECONDS)->isFuture())
            ->isDefined();
    }

    /**
     * Whether a machine can still send its sign-in with the code.
     */
    protected function isWaitingOnCode(): bool
    {
        return $this->pendingCode()->isOpen();
    }

    /**
     * Forgets the code, and who would have signed in with it.
     */
    private function clearCode(): void
    {
        $this->clearAll($this->code_digest, $this->code_actor_id);
    }

    /**
     * Whether the service gives the address it gave before, after a new start or since it is known to stay.
     */
    private function isGivenAgain(string $address): bool
    {
        $isSame = $this->address->select($address)->isDefined();

        return $isSame && ($this->is_address_kept || $this->state->is(TunnelStatus::Starting));
    }

    /**
     * Has the program of the tunnel start again, however it was before.
     */
    private function startAnew(): void
    {
        $this->clearAll($this->fault, $this->owners_told_at, $this->closed_at, $this->printed_address, $this->seen_at);
        $this->clearAll($this->reach, $this->checked_at);

        $this->is_renamed = false;

        $this->enter(TunnelStatus::Starting);
    }

    /**
     * A name nobody else has.
     */
    private static function newName(): string
    {
        return 'journal-'.Str::lower(Str::random(self::NAME_LETTERS));
    }

    /**
     * Saves the tunnel in the state, with since when it is in it.
     */
    private function enter(TunnelStatus $state): void
    {
        $this->state = $state;
        $this->changed_at = now();

        if ($state->is(TunnelStatus::Open)) {
            $this->closed_at->clear();
            $this->owners_told_at->clear();

            $this->is_renamed = false;
        } elseif ($this->closed_at->isEmpty()) {
            $this->closed_at = now();
        }

        $this->save();

        $this->raise(new JournalTunnelChanged($this->id));
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the tunnel the journal uses, also while it is turned off.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function chosen(Builder $query): void
    {
        $query->where('is_chosen', true);
    }

    /**
     * Limits the query to the tunnel that is to be open.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function turnedOn(Builder $query): void
    {
        $query->chosen()->where('is_turned_on', true);
    }

    /**
     * Limits the query to the tunnel of the service.
     *
     * @param  Builder<self>  $query
     * @param  string  $provider
     */
    #[Scope]
    protected function forProvider(Builder $query, string $provider): void
    {
        $query->where('provider', $provider);
    }

    /**
     * Limits the query to the tunnel that waits for a machine with the code, while it can still be used.
     *
     * @param  Builder<self>  $query
     * @param  string  $code
     */
    #[Scope]
    protected function waitingOnCode(Builder $query, string $code): void
    {
        $query->where('code_digest', self::digestOf($code))->where('code_expires_at', '>', now());
    }
}
