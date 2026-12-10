<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sharing\Enums\GatewayEndpointStatus;
use App\Deprecated\Sharing\Enums\GatewayOperationType;
use App\Deprecated\Sharing\Events\ShareGatewayChanged;
use App\Deprecated\Sharing\Events\ShareGatewayDefaultLost;
use App\Deprecated\Sharing\Events\ShareGatewayMadeDefault;
use App\Deprecated\Sharing\Models\Concerns\Api\ShareGatewayConfigurationRelationApi;
use App\Deprecated\Sharing\Resources\ShareGatewayConfigurationResource;
use App\Deprecated\Sharing\Support\Gateways\Data\GatewayConfigurationPin;
use App\Deprecated\Sharing\Support\Gateways\GatewayConfiguration;
use App\Deprecated\Sharing\Support\SourceAddressRule;
use App\Deprecated\Support\Concerns\OrdersById;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use PhpOption\Option;
use App\Deprecated\Sharing\Models\ShareGatewayEndpoint;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Sharing\Models\ShareGatewayOperation;
use App\Deprecated\Sharing\Models\SharePreview;

/**
 * @property string $id
 * @property string $gateway_key
 * @property int $configuration_version
 * @property GatewayConfigurationPin $settings
 * @property bool $is_default
 * @property CarbonImmutable|null $disabled_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ShareGatewayEndpoint> $endpoints
 * @property-read int|null $endpoints_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Share> $liveShares
 * @property-read int|null $live_shares_count
 * @property-read int $next_endpoint_version
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Share> $openShares
 * @property-read int|null $open_shares_count
 * @property-read RecordMetadata $record_metadata
 * @property-read Option<ShareGatewayEndpoint> $running_endpoint
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ShareGatewayEndpoint> $runningEndpoints
 * @property-read int|null $running_endpoints_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ShareGatewayOperation> $shareGatewayOperations
 * @property-read int|null $share_gateway_operations_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, SharePreview> $sharePreviews
 * @property-read int|null $share_previews_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Share> $shares
 * @property-read int|null $shares_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Share> $sharesAwaitingGateway
 * @property-read int|null $shares_awaiting_gateway_count
 * @property-read SourceAddressRule $source_address_rule
 * @property-read GatewayConfiguration $to_configuration
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ShareGatewayOperation> $unfinishedOpens
 * @property-read int|null $unfinished_opens_count
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ShareGatewayConfiguration extends JournalModel implements RootModel
{
    use Linkable;
    use OrdersById;
    use ShareGatewayConfigurationRelationApi;

    /**
     * The most gateways one reopening asks to open again.
     */
    public const int REOPEN_BATCH = 100;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'configuration_version' => 'integer',
            'settings' => GatewayConfigurationPin::class,
            'is_default' => 'boolean',
            'disabled_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The gateway's next settings revision, numbered after every earlier one and not yet the default; earlier
     * revisions stay for the shares that pin them. A command calls it under the installation lock, so two revisions
     * never take one number.
     */
    public static function create(GatewayConfigurationPin $settings, int $version): self
    {
        $configuration = new self();
        $configuration->gateway_key = $settings->gatewayKey;
        $configuration->configuration_version = $version;
        $configuration->settings = $settings;
        $configuration->is_default = false;
        $configuration->saveAndAssert();
        $configuration->raise($configuration->changedEvent());

        return $configuration;
    }

    // ----------[ Mutations ]----------

    /**
     * Takes the gateway out of use: no new share or preview uses it, and it is no longer the default. The provider's
     * account and domain are left as they are.
     */
    public function disable(): void
    {
        $this->disabled_at = CarbonImmutable::now();
        $this->is_default = false;
        $this->saveAndAssert();
        $this->raise($this->changedEvent());
    }

    /**
     * This revision is no longer the one new shares use when the owner names none, as another becomes it.
     */
    public function loseDefault(): void
    {
        $this->is_default = false;
        $this->save();
        $this->raise(new ShareGatewayDefaultLost($this->id));
    }

    /**
     * Makes this revision the one new shares use when the owner names none; the caller first ends every other default.
     */
    public function makeDefault(): void
    {
        $this->is_default = true;
        $this->save();
        $this->raise(new ShareGatewayMadeDefault($this->id));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the configuration still serves a live share.
     */
    public function servesLiveShare(): bool
    {
        return $this->liveShares()->exists();
    }

    public function isDisabled(): bool
    {
        return $this->disabled_at !== null;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ShareGatewayConfigurationResource
    {
        return ShareGatewayConfigurationResource::from($this);
    }

    /**
     * The public address a share's token opens under this configuration.
     */
    public function shareUrl(string $token): string
    {
        return rtrim($this->settings->publicOrigin, '/').'/s/'.$token;
    }

    /**
     * The newest endpoint the run keeps running, none when the run runs none.
     *
     * @return Option<ShareGatewayEndpoint>
     */
    public function runningEndpointOf(string $runId): Option
    {
        $running = $this->runningEndpoints->first(static fn (ShareGatewayEndpoint $endpoint) => $endpoint->run_id === $runId);

        return Option::fromValue($running);
    }

    /**
     * The open endpoints the run started.
     *
     * @return Collection<int, ShareGatewayEndpoint>
     */
    public function openEndpointsOf(string $runId): Collection
    {
        return $this->runningEndpoints->filter(static fn (ShareGatewayEndpoint $endpoint) => $endpoint->run_id === $runId
            && $endpoint->status === GatewayEndpointStatus::Open)->values();
    }

    /**
     * The running endpoints another run started.
     *
     * @return Collection<int, ShareGatewayEndpoint>
     */
    public function endpointsRunningOutside(string $runId): Collection
    {
        return $this->runningEndpoints->reject(static fn (ShareGatewayEndpoint $endpoint) => $endpoint->run_id === $runId)->values();
    }

    // ----------[ Accessors ]----------

    /**
     * The newest running endpoint, none while no endpoint runs.
     *
     * @return Attribute<Option<ShareGatewayEndpoint>, never>
     */
    protected function runningEndpoint(): Attribute
    {
        return Accessor::get(fn () => Option::fromValue($this->runningEndpoints->first()));
    }

    /**
     * The version a new endpoint takes, after every version the configuration had.
     *
     * @return Attribute<int, never>
     */
    protected function nextEndpointVersion(): Attribute
    {
        return Accessor::get(fn () => (int) $this->endpoints()->max('endpoint_version') + 1);
    }

    /**
     * How this gateway's forwarded requests name the visitor: none until a gateway's fixture proves the header it
     * overwrites.
     *
     * @return Attribute<SourceAddressRule, never>
     */
    protected function sourceAddressRule(): Attribute
    {
        return Accessor::get(fn () => SourceAddressRule::none());
    }

    /**
     * @return Attribute<GatewayConfiguration, never>
     */
    protected function toConfiguration(): Attribute
    {
        return Accessor::get(
            fn () => new GatewayConfiguration($this->id, $this->configuration_version, $this->settings),
        );
    }

    // ----------[ Relations ]----------

    /**
     * @return HasMany<ShareGatewayEndpoint, $this>
     */
    public function endpoints(): HasMany
    {
        return $this->hasMany(ShareGatewayEndpoint::class);
    }

    /**
     * The endpoint of that version the run started.
     *
     * @return HasMany<ShareGatewayEndpoint, $this>
     */
    public function endpointOf(int $version, string $runId): HasMany
    {
        return $this->endpoints()->atVersion($version)->ofRun($runId);
    }

    /**
     * The endpoints still opening or open, newest version first.
     *
     * @return HasMany<ShareGatewayEndpoint, $this>
     */
    public function runningEndpoints(): HasMany
    {
        return $this->endpoints()->stillRunning()->newestVersionFirst();
    }

    // ----------[ Scopes ]----------

    /**
     * The configurations with an open endpoint the run started.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function havingOpenEndpointsOf(Builder $query, string $runId): void
    {
        $query->whereHas('endpoints', static fn (Builder $endpoint) => $endpoint->ofRun($runId)->open());
    }

    /**
     * The configurations with a running endpoint another run started.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function havingEndpointsRunningOutside(Builder $query, string $runId): void
    {
        $query->whereHas('runningEndpoints', static fn (Builder $endpoint) => $endpoint->notOfRun($runId));
    }

    /**
     * The configurations marked default, other than this one.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function defaultOtherThan(Builder $query, string $configurationId): void
    {
        $query->markedDefault()->whereKeyNot($configurationId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function enabled(Builder $query): void
    {
        $query->whereNull('disabled_at');
    }

    /**
     * A batch of the enabled gateways that serve a live share and have no open request waiting, oldest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function reopenBatch(Builder $query): void
    {
        $query->enabled()
            ->whereHas('liveShares')
            ->whereDoesntHave('unfinishedOpens')
            ->oldestFirst()
            ->limit(self::REOPEN_BATCH);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function forGateway(Builder $query, string $gatewayKey): void
    {
        $query->where('gateway_key', $gatewayKey);
    }

    /**
     * The configuration with the highest version, alone.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function newestVersion(Builder $query): void
    {
        $query->orderByDesc('configuration_version')->limit(1);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function markedDefault(Builder $query): void
    {
        $query->where('is_default', true);
    }

    /**
     * The event that notifies this revision was configured or disabled.
     */
    private function changedEvent(): ShareGatewayChanged
    {
        return new ShareGatewayChanged(
            $this->id,
            $this->configuration_version,
            $this->isDisabled(),
            CarbonImmutable::now(),
        );
    }

    /**
     * The shares this gateway serves that wait for it to open, oldest first, at most as many as may be live at once.
     *
     * @return HasMany<Share, $this>
     */
    public function sharesAwaitingGateway(): HasMany
    {
        return $this->hasMany(Share::class, 'share_gateway_configuration_id')
            ->awaitingGateway()
            ->oldestFirst()
            ->limit(Share::LIVE_LIMIT);
    }

    /**
     * The shares this gateway serves that have not ended, oldest first, at most as many as may be live at once.
     *
     * @return HasMany<Share, $this>
     */
    public function openShares(): HasMany
    {
        return $this->hasMany(Share::class, 'share_gateway_configuration_id')
            ->stillOpen()
            ->oldestFirst()
            ->limit(Share::LIVE_LIMIT);
    }

    /**
     * The requests to open this gateway's endpoint that have not finished.
     *
     * @return HasMany<ShareGatewayOperation, $this>
     */
    public function unfinishedOpens(): HasMany
    {
        return $this->hasMany(ShareGatewayOperation::class, 'share_gateway_configuration_id')
            ->unfinished()
            ->ofType(GatewayOperationType::Open);
    }

    /**
     * The shares this gateway serves that are live now.
     *
     * @return HasMany<Share, $this>
     */
    public function liveShares(): HasMany
    {
        return $this->hasMany(Share::class, 'share_gateway_configuration_id')->liveNow();
    }

    /**
     * The share gateway operations of the record.
     *
     * @return HasMany<ShareGatewayOperation, $this>
     */
    public function shareGatewayOperations(): HasMany
    {
        return $this->hasMany(ShareGatewayOperation::class, 'share_gateway_configuration_id');
    }

    /**
     * The share previews of the record.
     *
     * @return HasMany<SharePreview, $this>
     */
    public function sharePreviews(): HasMany
    {
        return $this->hasMany(SharePreview::class, 'share_gateway_configuration_id');
    }

    /**
     * The shares of the record.
     *
     * @return HasMany<Share, $this>
     */
    public function shares(): HasMany
    {
        return $this->hasMany(Share::class, 'share_gateway_configuration_id');
    }
}
