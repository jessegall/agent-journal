<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Actors\ActorReference;
use App\Agents\Data\AgentProjectChangeData;
use App\Agents\Enums\RestartSetting;
use App\Agents\Enums\RestartStage;
use App\Agents\Events\AgentRestartApplied;
use App\Agents\Events\AgentRestartFailed;
use App\Agents\Events\AgentRestartRequested;
use App\Agents\Events\AgentRestartWidened;
use App\Agents\Events\AgentRunKillRequested;
use App\Agents\Resources\AgentRestartResource;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\AuthoredModel;
use App\Records\Contracts\ReadableModel;
use App\Sessions\Models\SessionTurn;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * One restart of an agent's running session. It waits for the running turn to stop, ends its run when it does not
 * stop in time, and is applied once the turn ended; a further change while it waits joins it.
 *
 * @property string $id
 * @property string $agent_id
 * @property string $session_id
 * @property string|null $turn_id
 * @property Collection<int, RestartSetting> $settings
 * @property AgentProjectChangeData|null $project_change
 * @property bool|null $projects_restored
 * @property RestartStage $stage
 * @property CarbonImmutable $requested_at
 * @property CarbonImmutable $kill_due_at
 * @property CarbonImmutable|null $kill_requested_at
 * @property CarbonImmutable|null $applied_at
 * @property CarbonImmutable|null $settled_at
 * @property string|null $failure
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
final class AgentRestart extends JournalModel implements AuthoredModel, ReadableModel
{
    use BoundedReads;
    use Linkable;

    public const int FAILURE_CHARACTER_LIMIT = 300;

    /**
     * The seconds a running turn is given to end by itself before its run is ended.
     */
    public const int KILL_SECOND_LIMIT = 30;

    protected function casts(): array
    {
        return [
            'settings' => AsEnumCollection::of(RestartSetting::class),
            'stage' => RestartStage::class,
            'project_change' => AgentProjectChangeData::class,
            'projects_restored' => 'boolean',
            'requested_at' => 'immutable_datetime',
            'kill_due_at' => 'immutable_datetime',
            'kill_requested_at' => 'immutable_datetime',
            'applied_at' => 'immutable_datetime',
            'settled_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The running session is asked to restart on the changed settings, while the turn runs or at once when none does.
     */
    public static function create(
        AgentSession $session,
        SessionTurn|null $turn,
        AgentProjectChangeData|null $projectChange,
        RestartSetting ...$settings,
    ): self {
        $restart = new self();
        $restart->setRequest($session, $turn, ...$settings);
        $restart->project_change = $projectChange;
        $restart->saveAndAssert();

        $requested = new AgentRestartRequested(
            $restart->id,
            $restart->agent_id,
            $restart->session_id,
            $restart->turn_id,
            $restart->kill_due_at,
        );

        $restart->raise($requested);

        return $restart;
    }

    // ----------[ Mutations ]----------

    /**
     * A further change while the restart waits: it joins this restart.
     */
    public function widen(AgentProjectChangeData|null $projectChange, RestartSetting ...$settings): void
    {
        if ($projectChange !== null) {
            $this->project_change = $projectChange->after($this->project_change);
        }

        $this->settings = $this->settings->merge(array_values($settings))->unique()->values();
        $this->saveAndAssert();
        $this->raise(new AgentRestartWidened($this->id, $this->agent_id));
    }

    /**
     * The running turn did not end in time, so its run is ended.
     */
    public function markKillRequested(): void
    {
        $this->stage = RestartStage::Stopping;
        $this->kill_requested_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new AgentRunKillRequested($this->id, $this->agent_id, $this->session_id));
    }

    /**
     * The session works on the new settings from its next turn on.
     */
    public function markApplied(): void
    {
        $this->stage = RestartStage::Restarted;
        $this->applied_at = CarbonImmutable::now();
        $this->settled_at = $this->applied_at;
        $this->saveAndAssert();
        $this->raise(new AgentRestartApplied($this->id, $this->agent_id, $this->session_id));
    }

    /**
     * The restart cannot be applied, and keeps the reason why.
     */
    public function fail(string $reason, bool $projectsRestored): void
    {
        $this->stage = RestartStage::Failed;
        $this->projects_restored = $projectsRestored;
        $this->failure = Str::limit($reason, self::FAILURE_CHARACTER_LIMIT);
        $this->settled_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new AgentRestartFailed($this->id, $this->agent_id, $this->session_id));
    }

    // ----------[ Internals ]----------

    private function setRequest(AgentSession $session, SessionTurn|null $turn, RestartSetting ...$settings): void
    {
        $this->agent_id = $session->agent_id;
        $this->session_id = $session->id;
        $this->turn_id = $turn?->id;
        $this->settings = collect($settings)->unique()->values();
        $this->stage = RestartStage::Waiting;
        $this->requested_at = CarbonImmutable::now();
        $this->kill_due_at = $this->requested_at->addSeconds(self::KILL_SECOND_LIMIT);
    }

    // ----------[ Queries ]----------

    public static function findLocked(string $id): self
    {
        return self::query()->lockForUpdate()->findOrFail($id);
    }

    public static function findLockedForSettlement(string $id): self
    {
        $restart = self::query()->findOrFail($id);
        Agent::findLockedForFolderChange($restart->agent_id);

        return self::findLocked($id);
    }

    public static function findOpenOfAgent(string $agentId): self|null
    {
        return self::query()->ofAgent($agentId)->open()->lockForUpdate()->first();
    }

    /**
     * @param  list<string>  $ids
     * @return array<string, self>
     */
    public static function findOpenOfAgents(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return self::query()->ofAgents($ids)->open()->limit(count($ids))->get()->keyBy('agent_id')->all();
    }

    /**
     * Whether the run of this turn was ended for a restart, so its end is an interruption, not a failure.
     */
    public static function isKilledTurn(string $turnId): bool
    {
        return self::query()->killedIn($turnId)->exists();
    }

    /**
     * The agent the restart belongs to.
     */
    public function author(): ActorReference
    {
        return ActorReference::forAgent($this->agent_id);
    }

    public function asResource(): AgentRestartResource
    {
        return AgentRestartResource::from($this);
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
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function ofAgents(Builder $query, array $ids): void
    {
        $query->whereIn('agent_id', $ids);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNull('settled_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function killedIn(Builder $query, string $turnId): void
    {
        $query->where('turn_id', $turnId)->whereNotNull('kill_requested_at');
    }
}
