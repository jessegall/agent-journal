<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sharing\Enums\GatewayEndpointStatus;
use App\Deprecated\Sharing\Events\ShareGatewayEndpointFoundHealthy;
use App\Deprecated\Sharing\Events\ShareGatewayEndpointMoved;
use App\Deprecated\Sharing\Models\Concerns\Api\ShareGatewayEndpointRelationApi;
use App\Deprecated\Sharing\Resources\ShareGatewayEndpointResource;
use App\Deprecated\Sharing\Support\Gateways\GatewayEndpoint;
use App\Deprecated\Support\Concerns\OrdersById;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Deprecated\Sharing\Models\ShareGatewayConfiguration;
use App\Deprecated\Sharing\Models\ShareGatewayOperation;

/**
 * @property string $id
 * @property string $share_gateway_configuration_id
 * @property int $endpoint_version
 * @property string $run_id
 * @property string $public_origin
 * @property GatewayEndpointStatus $status
 * @property CarbonImmutable|null $last_health_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 * @property-read ShareGatewayConfiguration $shareGatewayConfiguration
 * @property-read Collection<int, ShareGatewayOperation> $shareGatewayOperations
 * @property-read int|null $share_gateway_operations_count
 * @property-read GatewayEndpoint $to_gateway_endpoint
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ShareGatewayEndpoint extends JournalModel
{
    use Linkable;
    use OrdersById;
    use ShareGatewayEndpointRelationApi;

    /**
     * How long after its last healthy report an endpoint still counts as healthy.
     */
    private const int HEALTHY_SECONDS = 45;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'endpoint_version' => 'integer',
            'status' => GatewayEndpointStatus::class,
            'last_health_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new endpoint version of the configuration, opening under the run on the configuration's public origin.
     */
    public static function create(ShareGatewayConfiguration $configuration, int $version, string $runId): self
    {
        $endpoint = new self();
        $endpoint->share_gateway_configuration_id = $configuration->id;
        $endpoint->endpoint_version = $version;
        $endpoint->run_id = $runId;
        $endpoint->public_origin = $configuration->settings->publicOrigin;
        $endpoint->status = GatewayEndpointStatus::Opening;
        $endpoint->save();

        return $endpoint;
    }

    // ----------[ Mutations ]----------

    /**
     * The endpoint is in the state given.
     */
    public function moveTo(GatewayEndpointStatus $status): void
    {
        $this->status = $status;
        $this->saveAndAssert();
        $this->raise(new ShareGatewayEndpointMoved($this->id, $status));
    }

    /**
     * Notes a healthy report; an unhealthy one leaves the last healthy time to age.
     */
    public function recordHealthy(): void
    {
        $this->last_health_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new ShareGatewayEndpointFoundHealthy($this->id));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the endpoint answered a health check within the last 45 seconds.
     */
    public function isHealthy(): bool
    {
        return $this->last_health_at !== null && $this->last_health_at->isAfter(
            CarbonImmutable::now()->subSeconds(self::HEALTHY_SECONDS),
        );
    }

    public function isVersion(int $version): bool
    {
        return $this->endpoint_version === $version;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ShareGatewayEndpointResource
    {
        return ShareGatewayEndpointResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * The endpoint as its gateway knows it: run, version, public origin and the reference its program is kept under.
     *
     * @return Attribute<GatewayEndpoint, never>
     */
    protected function toGatewayEndpoint(): Attribute
    {
        return Accessor::get(fn () => $this->gatewayEndpoint());
    }

    // ----------[ Relations ]----------

    /**
     * @return HasMany<ShareGatewayOperation, $this>
     */
    public function shareGatewayOperations(): HasMany
    {
        return $this->hasMany(ShareGatewayOperation::class, 'share_gateway_endpoint_id');
    }

    // ----------[ Internals ]----------

    private function gatewayEndpoint(): GatewayEndpoint
    {
        $reference = GatewayEndpoint::referenceOf($this->run_id, $this->endpoint_version);

        return new GatewayEndpoint($this->run_id, $this->endpoint_version, $this->public_origin, $reference);
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofConfiguration(Builder $query, string $configurationId): void
    {
        $query->where('share_gateway_configuration_id', $configurationId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofRun(Builder $query, string $runId): void
    {
        $query->where('run_id', $runId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notOfRun(Builder $query, string $runId): void
    {
        $query->where('run_id', '!=', $runId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function stillRunning(Builder $query): void
    {
        $query->whereIn('status', [GatewayEndpointStatus::Opening->value, GatewayEndpointStatus::Open->value]);
    }

    /**
     * The endpoints newest version first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestVersionFirst(Builder $query): void
    {
        $query->orderByDesc('endpoint_version');
    }

    /**
     * The open endpoints.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->where('status', GatewayEndpointStatus::Open->value);
    }

    /**
     * The endpoint of that version.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function atVersion(Builder $query, int $version): void
    {
        $query->where('endpoint_version', $version);
    }

    /**
     * The share gateway configuration the record belongs to.
     *
     * @return BelongsTo<ShareGatewayConfiguration, $this>
     */
    public function shareGatewayConfiguration(): BelongsTo
    {
        return $this->belongsTo(ShareGatewayConfiguration::class, 'share_gateway_configuration_id');
    }
}
