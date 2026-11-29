<?php

declare(strict_types=1);

namespace App\Models\Projects;

use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Concerns\OrdersById;
use App\Events\Connections\PlacementGrantRevoked;
use App\Models\Support\Accessor;
use App\Models\Support\JournalModel;
use App\Models\Support\ProjectMembership;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Exceptions\BindingRuntimeRefused;
use App\Projects\Values\PlacementTuple;
use App\Records\Contracts\ReadableModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * The placement an agent's starts on a linked folder run under, one per agent: continue, turn request and a driver switch
 * load it by the agent, and a start whose placement no longer matches it whole is refused, even on the same host.
 *
 * @property string $id
 * @property string $agent_id
 * @property string $project_id
 * @property string $environment_id
 * @property ProjectSourceType $source_type
 * @property string $source_id
 * @property string $host_id
 * @property string|null $daemon_id
 * @property string|null $root_identity
 * @property int $authority_generation
 * @property string $access
 * @property int $runtime_generation
 * @property CarbonImmutable|null $revoked_at
 * @property-read PlacementTuple $placement
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
final class PlacementGrant extends JournalModel implements ReadableModel
{
    /**
     * The most grants one folder holds that a read lists at once.
     */
    public const int LISTED_MAXIMUM = 100;

    use BoundedReads;
    use Linkable;
    use OrdersById;
    use ProjectMembership;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source_type' => ProjectSourceType::class,
            'authority_generation' => 'integer',
            'runtime_generation' => 'integer',
            'revoked_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The agent's grant at the placement, made the first time it starts there and placed anew on a later start; a
     * revoked grant is never placed again.
     *
     * @throws BindingRuntimeRefused when the agent's grant was revoked
     */
    public static function create(PlacementTuple $placement): self
    {
        $grant = self::query()->ofAgent($placement->agentId)->lockForUpdate()->firstOr(fn () => new self());
        $grant->assertNotRevoked($placement);

        $grant->agent_id = $placement->agentId;
        $grant->project_id = $placement->projectId;
        $grant->environment_id = $placement->environmentId;
        $grant->source_type = $placement->sourceType;
        $grant->source_id = $placement->sourceId;
        $grant->host_id = $placement->hostId;
        $grant->daemon_id = $placement->daemonId;
        $grant->root_identity = $placement->rootIdentity;
        $grant->authority_generation = $placement->authorityGeneration;
        $grant->access = $placement->access;
        $grant->runtime_generation = $placement->runtimeGeneration;
        $grant->saveAndAssert();

        return $grant;
    }

    // ----------[ Mutations ]----------

    /**
     * Ends the grant for good: no start of its agent runs under it again.
     */
    public function revoke(CarbonImmutable $revokedAt): void
    {
        $this->revoked_at = $revokedAt;
        $this->saveAndAssert();
        $this->raise(new PlacementGrantRevoked($this->id, $this->agent_id));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the grant still places a start at the placement: not revoked, and the same in every part.
     */
    public function places(PlacementTuple $placement): bool
    {
        return $this->revoked_at === null && $this->placement->isSameAs($placement);
    }

    // ----------[ Accessors ]----------

    /**
     * Where the grant places the agent, as the tuple a start compares.
     *
     * @return Attribute<PlacementTuple, never>
     */
    protected function placement(): Attribute
    {
        return Accessor::get(fn (): PlacementTuple => new PlacementTuple(
            $this->project_id,
            $this->environment_id,
            $this->source_type,
            $this->source_id,
            $this->host_id,
            $this->daemon_id,
            $this->root_identity,
            $this->authority_generation,
            $this->agent_id,
            $this->access,
            $this->runtime_generation,
        ));
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a placement that is not the granted one in every part, or a revoked grant.
     *
     * @throws BindingRuntimeRefused
     */
    public function assertPlaces(PlacementTuple $placement): void
    {
        if ($this->revoked_at !== null) {
            throw BindingRuntimeRefused::grantRevoked($this->source_id);
        }

        if (! $this->placement->isSameAs($placement)) {
            throw BindingRuntimeRefused::placementChanged($this->source_id);
        }
    }

    /**
     * @throws BindingRuntimeRefused when the agent's grant was revoked
     */
    private function assertNotRevoked(PlacementTuple $placement): void
    {
        if ($this->revoked_at !== null) {
            throw BindingRuntimeRefused::grantRevoked($placement->sourceId);
        }
    }

    // ----------[ Queries ]----------

    /**
     * The agent's grant, none before it first started on a linked folder.
     */
    public static function findForAgent(string $agentId): self|null
    {
        return self::query()->ofAgent($agentId)->first();
    }

    /**
     * The grants placed on the folder not revoked yet, at most the listed number.
     *
     * @return list<self>
     */
    public static function findUnrevokedOnBinding(string $bindingId): array
    {
        return array_values(
            self::query()->onSource(ProjectSourceType::Binding, $bindingId)->unrevoked()->limit(self::LISTED_MAXIMUM)->get()->all(),
        );
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofAgent(Builder $query, string $agentId): void
    {
        $query->where('agent_id', $agentId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onSource(Builder $query, ProjectSourceType $sourceType, string $sourceId): void
    {
        $query->where('source_type', $sourceType)->where('source_id', $sourceId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unrevoked(Builder $query): void
    {
        $query->whereNull('revoked_at');
    }
}
