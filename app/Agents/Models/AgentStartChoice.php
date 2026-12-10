<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Agents\Dtos\SelectedAccount;
use App\Agents\Events\AgentStartChoiceMade;
use App\Agents\Resources\AgentStartChoiceResource;
use App\Drivers\DriverKey;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Casts\StringValueCast;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use App\Support\IdList;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The driver, model, account and effort an agent's next start runs on, chosen for a new agent or
 * a switch asked of a stopped agent. The message that starts the agent starts it on this choice.
 *
 * @property string $id
 * @property string $agent_id
 * @property DriverKey $driver
 * @property string $model
 * @property string|null $account_id
 * @property int|null $account_revision
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property string|null $effort
 * @property-read Agent $agent
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class AgentStartChoice extends JournalModel
{
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'driver' => StringValueCast::class.':'.DriverKey::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Makes a row for the agent's first selected start, at the effort it was given or the profile's default.
     */
    public static function create(
        string $agentId,
        DriverKey $driver,
        string $model,
        SelectedAccount|null $account = null,
        string|null $effort = null,
    ): self {
        $choice = new self();
        $choice->agent_id = $agentId;
        $choice->effort = $effort;
        $choice->choose($driver, $model, $account);

        return $choice;
    }

    // ----------[ Mutations ]----------

    /**
     * Replaces the driver, model and account of the agent's next start; the effort it was given stays.
     */
    public function choose(DriverKey $driver, string $model, SelectedAccount|null $account = null): void
    {
        $this->driver = $driver;
        $this->model = $model;
        $this->account_id = $account?->accountId;
        $this->account_revision = $account?->reviewedSignIn;
        $this->saveAndAssert();
        $this->raise(new AgentStartChoiceMade($this->agent_id));
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): AgentStartChoiceResource
    {
        return AgentStartChoiceResource::from($this);
    }

    /**
     * The account chosen with it and the sign-in revision seen then; none for the driver's default account.
     */
    public function selectedAccount(): SelectedAccount|null
    {
        if ($this->hasNoAccountPin()) {
            return null;
        }

        return new SelectedAccount($this->account_id, $this->account_revision);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Agent, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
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
     * @param  array<int, int|string>  $ids
     */
    #[Scope]
    protected function ofAgents(Builder $query, array|string ...$ids): void
    {
        $flatIds = IdList::flatten($ids);

        $query->whereIn('agent_id', $flatIds);
    }

    /**
     * @phpstan-assert-if-false !=null $this->account_id
     * @phpstan-assert-if-false !=null $this->account_revision
     */
    private function hasNoAccountPin(): bool
    {
        return $this->account_id === null || $this->account_revision === null;
    }
}
