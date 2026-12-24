<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Enums\TunnelProvider;
use Domain\JournalLinks\Enums\TunnelState;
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
 * @property ClearableOption<string> $server
 * @property ClearableOption<string> $key_reference
 * @property bool $is_chosen
 * @property TunnelState $state
 * @property ClearableOption<string> $address
 * @property bool $is_address_kept
 * @property ClearableOption<string> $changed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> chosen()
 * @method static \App\Engine\Domains\ModelQuery<static> forProvider(\Domain\JournalLinks\Enums\TunnelProvider $provider)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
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
        'state' => TunnelState::Starting->value,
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
            'state' => TunnelState::class,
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
        return self::query()->forProvider($provider)->option()->getOrCall(static fn (): self => self::create($provider));
    }

    /**
     * A tunnel of the service that is not chosen and has no key.
     */
    private static function create(TunnelProvider $provider): self
    {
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
     * Opens the tunnel through another server from now on.
     */
    public function moveTo(string $server): void
    {
        $this->server = $server;

        $this->startAnew();
    }

    /**
     * Opens the tunnel with another sealed key from now on.
     */
    public function useKey(string $reference): void
    {
        $this->key_reference = $reference;

        $this->startAnew();
    }

    /**
     * Keeps how the tunnel is by its program. An address it gives again after a new start
     * counts as one that stays.
     */
    public function follow(TunnelReading $reading): void
    {
        foreach ($reading->address as $address) {
            $isSame = $this->address->select($address)->isDefined();

            $this->is_address_kept = $isSame && ($this->is_address_kept || $this->state->is(TunnelState::Starting));
            $this->address = $address;
        }

        $this->enter($reading->state);
    }

    /**
     * Has the program of the tunnel start again, whatever it said before.
     */
    private function startAnew(): void
    {
        $this->enter(TunnelState::Starting);
    }

    /**
     * Saves the tunnel in the state, with since when it is in it.
     */
    private function enter(TunnelState $state): void
    {
        $this->state = $state;
        $this->changed_at = now();

        $this->save();

        $this->raise(new JournalTunnelChanged($this->id));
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
        return $reading->state->isNot($this->state) || ! $reading->address->orElse($this->address)->isSameAs($this->address);
    }

    /**
     * Whether a link with the address may stop working: the service gave another one before, or gave only one so far.
     */
    public function mayChangeAddress(): bool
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
        return $this->address->filter(fn (): bool => $this->is_chosen && $this->state->is(TunnelState::Open));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): JournalTunnelResource
    {
        return JournalTunnelResource::from($this);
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
