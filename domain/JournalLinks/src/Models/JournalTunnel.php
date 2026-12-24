<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\JournalLinks\Data\UpdateTunnelAccessData;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Enums\TunnelProvider;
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
 * One service that can lead other journals to this one: what it is opened with, and how it is now. At most one is
 * chosen; without one no tunnel is open.
 *
 * @property string $id
 * @property TunnelProvider $provider
 * @property string $name
 * @property \App\Engine\Options\ClearableOption<string> $server
 * @property \App\Engine\Options\ClearableOption<string> $key_reference
 * @property bool $is_chosen
 * @property TunnelStatus $state
 * @property \App\Engine\Options\ClearableOption<string> $address
 * @property bool $is_address_kept
 * @property \App\Engine\Options\ClearableOption<string> $changed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @method static \App\Engine\Domains\ModelQuery<static> chosen()
 * @method static \App\Engine\Domains\ModelQuery<static> forProvider(\Domain\JournalLinks\Enums\TunnelProvider $provider)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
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
        'state' => TunnelStatus::Starting,
        'is_address_kept' => false,
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'provider' => TunnelProvider::class,
            'server' => ClearableOption::class,
            'key_reference' => ClearableOption::class,
            'is_chosen' => 'boolean',
            'state' => TunnelStatus::class,
            'address' => ClearableOption::class,
            'is_address_kept' => 'boolean',
            'changed_at' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The tunnel of the service, made when it is used for the first time. It keeps its name, so a service that takes a
     * name gives the same address each time.
     */
    public static function of(TunnelProvider $provider): self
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

        $this->startAnew();
    }

    /**
     * Has the tunnel closed. Its key stays for the next time.
     */
    public function close(): void
    {
        $this->is_chosen = false;

        $this->startAnew();
    }

    /**
     * Opens the tunnel with the server that was typed and the key that was sealed from now on; what is left out stays.
     *
     * @param  UpdateTunnelAccessData  $access
     * @param  Option<string>  $keyReference
     */
    public function updateAccess(UpdateTunnelAccessData $access, Option $keyReference = new None()): void
    {
        foreach ($access->serverName() as $server) {
            $this->server = $server;
        }

        foreach ($keyReference as $reference) {
            $this->key_reference = $reference;
        }

        if ($this->isDirty()) {
            $this->startAnew();
        }
    }

    /**
     * Keeps how the tunnel is by its program. An address it gives again after a new start
     * counts as one that stays.
     */
    public function follow(TunnelReading $reading): void
    {
        foreach ($reading->address as $address) {
            $isSame = $this->address->select($address)->isDefined();

            $this->is_address_kept = $isSame && ($this->is_address_kept || $this->state->is(TunnelStatus::Starting));
            $this->address = $address;
        }

        $this->enter($reading->state);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the tunnel has all it is opened with.
     */
    public function isReady(): bool
    {
        return ! $this->isWithoutServer() && ! $this->isWithoutKey();
    }

    /**
     * Whether the user still has to name the server of the service.
     */
    public function isWithoutServer(): bool
    {
        return $this->provider->needsServer() && $this->server->isEmpty();
    }

    /**
     * Whether the user still has to give a key.
     */
    public function isWithoutKey(): bool
    {
        return $this->key_reference->isEmpty();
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
        return $this->provider->is(TunnelProvider::Ngrok) && ! $this->is_address_kept;
    }

    // ----------[ Getters ]----------

    /**
     * The address other journals reach this one at now; none while the tunnel is not open.
     *
     * @return Option<string>
     */
    public function openAddress(): Option
    {
        return $this->address->filter(fn (): bool => $this->is_chosen && $this->state->is(TunnelStatus::Open));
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
     * Limits the query to the tunnel that is to be open.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function chosen(Builder $query): void
    {
        $query->where('is_chosen', true);
    }

    /**
     * Limits the query to the tunnel of the service.
     *
     * @param  Builder<self>  $query
     * @param  TunnelProvider  $provider
     */
    #[Scope]
    protected function forProvider(Builder $query, TunnelProvider $provider): void
    {
        $query->where('provider', $provider);
    }
}
