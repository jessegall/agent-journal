<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\SignIns\Dto\SignIn;
use App\Engine\SignIns\Dto\SignInDetails;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Events\JournalTunnelChanged;
use Domain\JournalLinks\Events\JournalTunnelEvent;
use Domain\JournalLinks\Resources\JournalTunnelResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * One service that can lead other journals to this one: the sign-in it is opened with, and how it is now. At most one is
 * chosen, and it is open unless it is turned off.
 *
 * @property string $id
 * @property string $provider
 * @property string $name
 * @property ClearableOption<string> $server
 * @property ClearableOption<string> $key_reference
 * @property bool $is_chosen
 * @property bool $is_turned_on
 * @property TunnelStatus $state
 * @property ClearableOption<string> $address
 * @property bool $is_address_kept
 * @property ClearableOption<string> $changed_at
 * @property ClearableOption<string> $signer_actor_id
 * @property ClearableOption<string> $username
 * @property ClearableOption<string> $own_address
 * @property bool $is_key_shared
 * @property ClearableOption<string> $signed_in_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> chosen()
 * @method static \App\Engine\Domains\ModelQuery<static> forProvider(string $provider)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> turnedOn()
 *
 * @mixin \Eloquent
 */
#[Table('journal_tunnels')]
#[ReloadSignal(JournalTunnelEvent::class)]
final class JournalTunnel extends RootModel
{
    /**
     * How many letters make the name of the tunnel one nobody else has.
     */
    private const int NAME_LETTERS = 12;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_chosen' => false,
        'is_turned_on' => true,
        'state' => TunnelStatus::Starting,
        'is_address_kept' => false,
        'is_key_shared' => true,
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
            'state' => TunnelStatus::class,
            'address' => ClearableOption::class,
            'is_address_kept' => 'boolean',
            'changed_at' => ClearableOption::class,
            'signer_actor_id' => ClearableOption::class,
            'username' => ClearableOption::class,
            'own_address' => ClearableOption::class,
            'is_key_shared' => 'boolean',
            'signed_in_at' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The tunnel of the service, made when it is used for the first time. It keeps its name, so a service that takes a
     * name gives the same address each time.
     */
    public static function of(string $provider): self
    {
        foreach (self::query()->forProvider($provider)->option() as $known) {
            return $known;
        }

        $tunnel = new self();

        $tunnel->provider = $provider;
        $tunnel->name = 'journal-'.Str::lower(Str::random(self::NAME_LETTERS));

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
     * Has the journal use another tunnel. The sign-in stays for the next time.
     */
    public function giveUpPlace(): void
    {
        $this->is_chosen = false;

        $this->startAnew();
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

        $this->enter($reading->state);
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
     * Whether it only opens again once the user signs in.
     */
    public function needsUser(): bool
    {
        return $this->state->is(TunnelStatus::Refused);
    }

    /**
     * Whether it broke off or never opened, while its program goes on trying.
     */
    public function isStopped(): bool
    {
        return $this->state->is(TunnelStatus::Stopped);
    }

    /**
     * Whether other journals reach this one through it now.
     */
    public function isOpen(): bool
    {
        return $this->is_chosen && $this->is_turned_on && $this->state->is(TunnelStatus::Open);
    }

    /**
     * Whether the tunnel is otherwise than its program shows.
     */
    public function differsFrom(TunnelReading $reading): bool
    {
        $address = $reading->address->orElse($this->address);

        return $reading->state->isNot($this->state) || ! $address->isSameAs($this->address);
    }

    /**
     * Whether a link with the address may stop working: the service gave another one before, or gave only one so far.
     */
    public function isAddressTemporary(): bool
    {
        return ! $this->is_address_kept;
    }

    /**
     * Whether the service gives the address it gave before, after a new start or since it is known to stay.
     */
    private function isGivenAgain(string $address): bool
    {
        $isSame = $this->address->select($address)->isDefined();

        return $isSame && ($this->is_address_kept || $this->state->is(TunnelStatus::Starting));
    }

    // ----------[ Getters ]----------

    /**
     * What may be shown of the sign-in.
     */
    public function signInDetails(): SignInDetails
    {
        return new SignInDetails($this->username, $this->server, $this->own_address);
    }

    /**
     * The address other journals reach this one at now; none while the tunnel is not open.
     *
     * @return Option<string>
     */
    public function openAddress(): Option
    {
        return $this->address->filter($this->isOpen(...));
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
     * Has the program of the tunnel start again, however it was before.
     */
    private function startAnew(): void
    {
        $this->enter(TunnelStatus::Starting);
    }

    /**
     * Saves the tunnel in the state, with since when it is in it.
     */
    private function enter(TunnelStatus $state): void
    {
        $this->state = $state;
        $this->changed_at = now();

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
        $query->where('is_chosen', true)->where('is_turned_on', true);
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
}
