<?php

declare(strict_types=1);

namespace App\Sharing\Models;

use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Sharing\Enums\GatewayOperationType;
use App\Sharing\Enums\GatewayOutcome;
use App\Sharing\Events\ShareGatewayOperationClaimed;
use App\Sharing\Events\ShareGatewayOperationFinished;
use App\Sharing\Exceptions\GatewayLeaseRefused;
use App\Sharing\Resources\ShareGatewayOperationResource;
use App\Sharing\Support\Gateways\GatewayConfiguration;
use App\Sharing\Support\Gateways\GatewayOperation;
use App\Support\Concerns\InsertsRecordSets;
use App\Support\Concerns\OrdersById;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use PhpOption\Option;

/**
 * @property string $id
 * @property string $share_gateway_configuration_id
 * @property int $configuration_version
 * @property string|null $share_gateway_endpoint_id
 * @property int|null $endpoint_version
 * @property GatewayOperationType $type
 * @property string|null $run_id
 * @property string|null $lease_token
 * @property CarbonImmutable|null $lease_ends_at
 * @property GatewayOutcome|null $outcome_code
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
final class ShareGatewayOperation extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use InsertsRecordSets;
    use Linkable;
    use OrdersById;

    private const int LEASE_SECONDS = 90;

    private const int LEASE_TOKEN_BYTES = 32;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => GatewayOperationType::class,
            'configuration_version' => 'integer',
            'lease_ends_at' => 'immutable_datetime',
            'outcome_code' => GatewayOutcome::class,
            'endpoint_version' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * An unclaimed request to open or close the endpoint of the configuration at its current version.
     */
    public static function create(
        ShareGatewayConfiguration $configuration,
        GatewayOperationType $type,
    ): self {
        $operation = self::unsaved($configuration, $type);
        $operation->save();

        return $operation;
    }

    /**
     * Writes an operation of the type for each configuration, in one insert.
     *
     * @param  list<ShareGatewayConfiguration>  $configurations
     * @return list<string> the ids of the rows written
     */
    public static function createManyForConfigurations(array $configurations, GatewayOperationType $type): array
    {
        $operations = array_map(
            fn (ShareGatewayConfiguration $configuration) => self::unsaved($configuration, $type),
            $configurations,
        );

        return self::insertRecords($operations);
    }

    // ----------[ Mutations ]----------

    /**
     * The run claims the operation for the endpoint under a new random lease token for 90 seconds, and gets what it
     * carries the operation out under.
     */
    public function claimFor(
        string $runId,
        ShareGatewayEndpoint $endpoint,
        GatewayConfiguration $configuration,
    ): GatewayOperation {
        $leaseToken = bin2hex(random_bytes(self::LEASE_TOKEN_BYTES));
        $leaseEndsAt = CarbonImmutable::now()->addSeconds(self::LEASE_SECONDS);
        $this->setLease($runId, $endpoint, $leaseToken, $leaseEndsAt);
        $this->saveAndAssert();
        $this->raise(new ShareGatewayOperationClaimed($this->id, $runId));

        return new GatewayOperation(
            $this->id,
            $runId,
            $endpoint->endpoint_version,
            $leaseToken,
            $leaseEndsAt->getTimestamp(),
            $configuration,
        );
    }

    /**
     * Ends the lease of the run that holds the operation, so another run claims it at once.
     */
    public function releaseLease(): void
    {
        $this->lease_ends_at = CarbonImmutable::now();
        $this->saveAndAssert();
    }

    /**
     * The operation finished with the outcome given.
     */
    public function finish(GatewayOutcome $outcome): void
    {
        $this->outcome_code = $outcome;
        $this->saveAndAssert();
        $this->raise(new ShareGatewayOperationFinished($this->id, $outcome));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether no run holds the operation now and it has no outcome.
     */
    public function isClaimable(): bool
    {
        return $this->outcome_code === null
            && ($this->run_id === null || $this->lease_ends_at === null || ! $this->lease_ends_at->isFuture());
    }

    /**
     * Whether the run holds the operation for this endpoint version under this lease token, whatever its deadline.
     */
    public function isHeldBy(string $runId, int $endpointVersion, string $leaseToken): bool
    {
        return $this->run_id === $runId
            && $this->endpoint_version === $endpointVersion
            && $this->lease_token !== null
            && hash_equals($this->lease_token, $leaseToken);
    }

    public function leaseIsLive(): bool
    {
        return $this->lease_ends_at !== null && $this->lease_ends_at->isFuture();
    }

    public function hasOutcome(): bool
    {
        return $this->outcome_code !== null;
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ShareGatewayOperationResource
    {
        return ShareGatewayOperationResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * The operation of one configuration, not yet written.
     */
    private static function unsaved(ShareGatewayConfiguration $configuration, GatewayOperationType $type): self
    {
        $operation = new self();
        $operation->share_gateway_configuration_id = $configuration->id;
        $operation->configuration_version = $configuration->configuration_version;
        $operation->type = $type;

        return $operation;
    }

    private function setLease(
        string $runId,
        ShareGatewayEndpoint $endpoint,
        string $token,
        CarbonImmutable $endsAt,
    ): void {
        $this->run_id = $runId;
        $this->share_gateway_endpoint_id = $endpoint->id;
        $this->endpoint_version = $endpoint->endpoint_version;
        $this->lease_token = $token;
        $this->lease_ends_at = $endsAt;
    }

    // ----------[ Queries ]----------

    /**
     * The id of the oldest operation no run holds now: never claimed, or claimed under a lease that ran out without an
     * outcome.
     *
     * @return Option<string>
     */
    public static function resolveNextClaimable(): Option
    {
        $shareGatewayOperationValue = self::query()->claimable()->oldestFirst()->value('id');

        return Option::fromValue($shareGatewayOperationValue)->map(strval(...));
    }

    /**
     * Which of these configurations already have an open waiting, by configuration id.
     *
     * @param  list<string>  $ids
     * @return list<string>
     */
    public static function resolveConfigurationsWaitingToOpen(array $ids): array
    {
        $configurationIds = self::query()
            ->unfinished()
            ->ofConfigurations($ids)
            ->ofType(GatewayOperationType::Open)
            ->pluck('share_gateway_configuration_id')
            ->all();

        $unique = array_unique($configurationIds);

        return array_values($unique);
    }

    /**
     * The unfinished requests to open the configuration's endpoint, locked for a change.
     *
     * @return Collection<int, self>
     */
    public static function findLockedUnfinishedOpensOf(string $configurationId): Collection
    {
        return self::query()->unfinished()->ofConfiguration($configurationId)->ofType(GatewayOperationType::Open)
            ->lockForUpdate()->get();
    }

    /**
     * The unfinished operations another run holds, locked for a change.
     *
     * @return Collection<int, self>
     */
    public static function findLockedUnfinishedClaimedByOtherThan(string $runId): Collection
    {
        return self::query()->unfinished()->claimedByOtherThan($runId)->lockForUpdate()->get();
    }

    /**
     * The operation of this id, read without a lock to learn which configuration to lock first.
     *
     * @throws GatewayLeaseRefused
     */
    public static function findOf(string $id): self
    {
        return self::query()->whereKey($id)->firstOr(GatewayLeaseRefused::throwing()->forOperation($id));
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function claimable(Builder $query): void
    {
        $query->unfinished()->where(
            fn (Builder $query) => $query->whereNull('lease_ends_at')->orWhere(
                'lease_ends_at',
                '<=',
                CarbonImmutable::now(),
            ),
        );
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unfinished(Builder $query): void
    {
        $query->whereNull('outcome_code');
    }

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
    protected function ofType(Builder $query, GatewayOperationType $type): void
    {
        $query->where('type', $type->value);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function claimedByOtherThan(Builder $query, string $runId): void
    {
        $query->whereNotNull('run_id')->where('run_id', '!=', $runId);
    }

    /**
     * The operations of the configurations.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function ofConfigurations(Builder $query, array $ids): void
    {
        $query->whereIn('share_gateway_configuration_id', $ids);
    }
}
