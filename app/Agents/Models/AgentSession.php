<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Actors\PresenceWindow;
use App\Agents\Events\SessionDepartureRequested;
use App\Agents\Resources\AgentSessionResource;
use App\Drivers\DriverKey;
use App\Mcp\Concerns\Linkable;
use App\Profiles\ProfileKey;
use App\Profiles\StartProfilePin;
use App\Sessions\Enums\SessionStatus;
use App\Sessions\Enums\TurnStatus;
use App\Sessions\Events\AgentSessionEnded;
use App\Sessions\Events\AgentSessionHeartbeatRecorded;
use App\Sessions\Events\SessionClosed;
use App\Sessions\Events\SessionOpened;
use App\Sessions\Events\SessionSettingsChanged;
use App\Sessions\Events\SessionSkillsHanded;
use App\Sessions\Events\SessionTurnChanged;
use App\Sessions\Events\TerminalSessionRegistered;
use App\Sessions\Models\SessionToken;
use App\Skills\Data\StartProfile;
use App\Skills\Models\SkillGeneration;
use App\States\Data\StackTarget;
use App\Support\Concerns\OrdersById;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\Casts\StringValueCast;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property string $id
 * @property string $agent_id
 * @property DriverKey $driver_key
 * @property string $account_id
 * @property string $model
 * @property string $effort
 * @property ProfileKey $profile_key
 * @property int $profile_revision
 * @property string|null $turn_failure
 * @property string|null $skill_generation_id
 * @property list<string> $skill_keys
 * @property string|null $container_id
 * @property TurnStatus $turn_status
 * @property SessionStatus $status
 * @property CarbonImmutable|null $ended_at
 * @property CarbonImmutable|null $departure_requested_at
 * @property CarbonImmutable|null $last_heartbeat_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property string|null $host_machine_folder_id
 * @property string|null $terminal_name
 * @property-read Agent|null $agent
 * @property-read SessionToken|null $sessionToken
 * @property-read mixed $target
 *
 * @mixin \Eloquent
 */
final class AgentSession extends JournalModel
{
    use Linkable;
    use OrdersById;

    /**
     * The most sessions an agent's session history shows.
     */
    public const int HISTORY_MAXIMUM = 100;

    /**
     * The most characters of a failed turn's reason a session keeps.
     */
    private const int TURN_FAILURE_LIMIT = 500;

    /**
     * A session's skills are none until its start records the keys it handed.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['skill_keys' => '[]'];

    /**
     * @return array<string, string>
     *
     * @column skill_keys list<string>
     */
    protected function casts(): array
    {
        return [
            'status' => SessionStatus::class,
            'ended_at' => 'immutable_datetime',
            'departure_requested_at' => 'immutable_datetime',
            'last_heartbeat_at' => 'immutable_datetime',
            'profile_key' => StringValueCast::class.':'.ProfileKey::class,
            'driver_key' => StringValueCast::class.':'.DriverKey::class,
            'profile_revision' => 'integer',
            'skill_keys' => 'array',
            'turn_status' => TurnStatus::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Keeps the container of the session's current run, so it can be stopped; the agent works in it from now.
     */
    public function runIn(string $containerId): void
    {
        $this->container_id = $containerId;
        $this->turn_status = TurnStatus::Working;
        $this->saveAndAssert();
        $this->raise(new SessionTurnChanged($this->id, $this->turn_status));
    }

    /**
     * A turn of the running session is queued: it shows starting from now, before a worker takes it up, so nobody
     * sees it idle meanwhile. A session that ended shows nothing until a new one starts.
     */
    public function queueTurn(): void
    {
        if (! $this->isActive()) {
            return;
        }

        $this->startTurn();
    }

    /**
     * A turn of the session begins: its container is being made.
     */
    public function startTurn(): void
    {
        $this->turn_status = TurnStatus::Starting;
        $this->saveAndAssert();
        $this->raise(new SessionTurnChanged($this->id, $this->turn_status));
    }

    /**
     * The session's turn ended: cleanly, or with its container failing.
     */
    public function endTurn(bool $isClean): void
    {
        $this->turn_status = $isClean ? TurnStatus::Idle : TurnStatus::Failed;
        $this->turn_failure = null;
        $this->saveAndAssert();
        $this->raise(new SessionTurnChanged($this->id, $this->turn_status));
    }

    /**
     * The turn failed, and the driver's own words say why, so the start screen and the agent bar can show them.
     */
    public function failTurn(string $reason): void
    {
        $this->turn_status = TurnStatus::Failed;
        $this->turn_failure = mb_substr($reason, 0, self::TURN_FAILURE_LIMIT);
        $this->saveAndAssert();
        $this->raise(new SessionTurnChanged($this->id, $this->turn_status));
    }

    /**
     * A new session of the agent on the driver and account, with the model and effort chosen and its profile pinned;
     * its stack opens on the base states once it is saved.
     */
    public static function create(
        Agent $agent,
        DriverKey $driver,
        string $accountId,
        string $model,
        string $effort,
        StartProfilePin $pin,
    ): self {
        $session = new self();
        $session->setOpening($agent, $driver, $accountId, $model, $effort, $pin);

        $session->saveAndAssert();
        $session->raise(new SessionOpened($agent->id, $session->id));

        return $session;
    }

    // ----------[ Mutations ]----------

    /**
     * Records the skills the session was handed at its first run, from the generation they were written from, and
     * which of them its agent must read before its work.
     *
     * @param  list<string>  $keys
     * @param  list<string>  $mandatoryKeys
     */
    public function handSkills(SkillGeneration $generation, array $keys, array $mandatoryKeys): void
    {
        $this->skill_generation_id = $generation->id;
        $this->skill_keys = $keys;
        $this->saveAndAssert();
        $this->raise(new SessionSkillsHanded($this->id, $generation->id, $keys, $mandatoryKeys));
    }

    /**
     * The session's next runs use this model and effort.
     */
    public function changeRunSettings(string $model, string $effort): void
    {
        $this->model = $model;
        $this->effort = $effort;
        $this->saveAndAssert();
        $this->raise(new SessionSettingsChanged($this->id));
    }

    /**
     * Ends the turn of the session with this id.
     */
    public static function endTurnOf(string $sessionId, bool $hasSucceeded): void
    {
        $session = self::findById($sessionId);
        $session->endTurn($hasSucceeded);
    }

    /**
     * The session's turn failed for the reason the driver gave, such as a refused sign-in.
     */
    public static function failTurnOf(string $sessionId, string $reason): void
    {
        $session = self::findById($sessionId);
        $session->failTurn($reason);
    }

    /**
     * Records that the session is to leave, kept apart from any turn: it takes no new turn from here on, and it ends
     * once its last attempt is confirmed gone. Asking again keeps the first time.
     */
    public function requestDeparture(CarbonImmutable $time): void
    {
        if ($this->departure_requested_at !== null) {
            return;
        }

        $this->departure_requested_at = $time;
        $this->saveAndAssert();
        $this->raise(new SessionDepartureRequested($this->id));
    }

    /**
     * The session runs in its own terminal in the linked folder, under the name its launcher picked.
     */
    public function runInHostFolder(string $folderId, string $terminalName): void
    {
        $this->host_machine_folder_id = $folderId;
        $this->terminal_name = $terminalName;
        $this->saveAndAssert();
        $this->raise(new TerminalSessionRegistered($this->id, $folderId));
    }

    /**
     * Ends the session at the given time; no run of it starts any more.
     */
    public function endAt(CarbonImmutable $time): void
    {
        $this->status = SessionStatus::Ended;
        $this->ended_at = $time;
        $this->saveAndAssert();
        $this->raise(new AgentSessionEnded($this->id));
        $this->raise(new SessionClosed($this->agent_id, $this->id));
    }

    /**
     * Whether any turn of the session ran in a container.
     */
    public function hasRunInContainer(): bool
    {
        return $this->container_id !== null;
    }

    /**
     * A sign of life from the agent.
     */
    public function recordHeartbeatAt(CarbonImmutable $time): void
    {
        $this->last_heartbeat_at = $time;
        $this->saveAndAssert();
        $this->raise(new AgentSessionHeartbeatRecorded($this->id));
    }

    // ----------[ Predicates ]----------

    public function hasEnded(): bool
    {
        return $this->status === SessionStatus::Ended;
    }

    /**
     * Whether the session has ended or given no sign of life since the moment: no heartbeat after it, or none at all
     * since it was made before it.
     */
    public function isQuietSince(CarbonImmutable $moment): bool
    {
        $lastSign = $this->last_heartbeat_at ?? $this->created_at;

        return $this->hasEnded() || ($lastSign instanceof CarbonImmutable && $lastSign->lessThan($moment));
    }

    public function isDeparting(): bool
    {
        return $this->isActive() && $this->departure_requested_at !== null;
    }

    public function isActive(): bool
    {
        return $this->status->isRunning();
    }

    /**
     * Whether the session runs and is not leaving, so it may start and take turns.
     */
    public function isTakingTurns(): bool
    {
        return $this->isActive() && ! $this->isDeparting();
    }

    public function hasSkill(string $key): bool
    {
        return in_array($key, $this->skill_keys, true);
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): AgentSessionResource
    {
        return AgentSessionResource::from($this);
    }

    /**
     * The skill keys the profile requires that the start handed to the session, in the profile's order.
     *
     * @return list<string>
     */
    public function requiredSkillKeys(StartProfile $profile): array
    {
        $skills = array_filter($profile->requiredSkills(), $this->hasSkill(...));

        return array_values($skills);
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<StackTarget, never>
     */
    protected function target(): Attribute
    {
        return Accessor::get(fn () => new StackTarget($this->agent_id, $this->id));
    }

    // ----------[ Relations ]----------

    /**
     * @return HasOne<SessionToken, $this>
     */
    public function sessionToken(): HasOne
    {
        return $this->hasOne(SessionToken::class, 'agent_session_id');
    }

    /**
     * @return BelongsTo<Agent, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    // ----------[ Internals ]----------

    private function setOpening(
        Agent $agent,
        DriverKey $driver,
        string $accountId,
        string $model,
        string $effort,
        StartProfilePin $pin,
    ): void {
        $this->agent_id = $agent->id;
        $this->driver_key = $driver;
        $this->account_id = $accountId;
        $this->model = $model;
        $this->effort = $effort;
        $this->profile_key = $pin->key;
        $this->profile_revision = $pin->revision;
        $this->status = SessionStatus::Active;
        $this->turn_status = TurnStatus::Idle;
    }

    // ----------[ Queries ]----------

    /**
     * Each account's newest sessions, newest first, by account id; at most the limit per account.
     *
     * @param  list<string>  $ids
     * @return array<string, list<self>>
     */
    public static function findRecentOfAccounts(array $ids, int $limit): array
    {
        $recent = [];

        foreach (self::query()->recentOfEachAccount($ids, $limit)->get() as $session) {
            $recent[$session->account_id][] = $session;
        }

        return $recent;
    }

    /**
     * How many running sessions each account has, by account id; an account with none is left out.
     *
     * @param  list<string>  $accountIds
     * @return array<string, int>
     */
    public static function resolveRunningCountsOf(array $accountIds): array
    {
        return self::query()->running()->ofAccounts($accountIds)->countedByAccount()
            ->pluck('running_count', 'account_id')->map(fn (mixed $count) => (int) $count)->all();
    }

    /**
     * Whether the session of this id has ended.
     */
    public static function hasEndedWithId(string $id): bool
    {
        return self::query()->whereKey($id)->ended()->exists();
    }

    /**
     * Whether the session of this id still runs.
     */
    public static function isRunningWithId(string $id): bool
    {
        return self::query()->whereKey($id)->running()->exists();
    }

    /**
     * Whether the session of this id has ended or given no sign of life since the moment.
     */
    public static function isQuietWithIdSince(string $id, CarbonImmutable $moment): bool
    {
        $session = self::findById($id);

        return $session->isQuietSince($moment);
    }

    /**
     * Whether the session still runs and is one of this agent's own.
     */
    public static function isRunningFor(string $sessionId, string $agentId): bool
    {
        return self::query()->whereKey($sessionId)->running()->ofAgents([$agentId])->exists();
    }

    /**
     * The session with this id.
     */
    public static function findById(string $sessionId): self
    {
        return self::query()->whereKey($sessionId)->firstOrFail();
    }

    /**
     * @return list<string>
     */
    public static function resolveDepartingIds(): array
    {
        $ids = self::query()->running()->departing()->limit(100)->pluck('id');

        return array_values($ids->all());
    }

    /**
     * The agent's sessions, newest first, at most HISTORY_MAXIMUM of them.
     *
     * @return list<self>
     */
    public static function findHistoryOf(string $agentId): array
    {
        $sessions = self::query()->ofAgent($agentId)->newestFirst()->limit(self::HISTORY_MAXIMUM)->get()->all();

        return array_values($sessions);
    }

    /**
     * The agent's most recent running session, or null when none runs.
     */
    public static function findLiveOf(string $agentId): self|null
    {
        return self::query()->runningFor($agentId)->newestFirst()->first();
    }

    /**
     * The resource of the agent's newest running session; none when it runs none.
     */
    public static function resolveLiveResourceOf(string $agentId): AgentSessionResource|null
    {
        $session = self::findLiveOf($agentId);

        if ($session === null) {
            return null;
        }

        return $session->asResource();
    }

    /**
     * The agent's most recent running session when it is this session, or null.
     */
    public static function findLiveSession(string $agentId, string $sessionId): self|null
    {
        $live = self::findLiveOf($agentId);

        if ($live?->id === $sessionId) {
            return $live;
        }

        return null;
    }

    /**
     * The agent's most recent session, or null when it never started.
     */
    public static function findLatestOf(string $agentId): self|null
    {
        return self::query()->ofAgents([$agentId])->newestFirst()->first();
    }

    /**
     * Each agent's newest session, running or ended, by agent id; an agent that never ran has none.
     *
     * @param  array<int, int|string>  $ids
     * @return array<string, self>
     */
    public static function findLatestOfAgents(array $ids): array
    {
        return self::query()->newestOfEach($ids)->limit(count($ids))->get()->keyBy('agent_id')->all();
    }

    /**
     * @param  list<string>  $ids
     * @return list<string>
     */
    public static function resolveRunningAgentIds(array $ids): array
    {
        $identities = self::query()->ofAgents($ids)->running()->oncePerAgent()->limit(count($ids))->get(['agent_id']);

        return array_values($identities->map(fn (self $session) => $session->agent_id)->all());
    }

    /**
     * The ids of the agent's own sessions, newest first.
     *
     * @return list<string>
     */
    public static function resolveIdsOfAgent(string $agentId, int $limit): array
    {
        $ids = self::query()
            ->ofAgents([$agentId])
            ->newestFirst()
            ->limit($limit)
            ->pluck('id');

        $sessionIds = array_map(strval(...), $ids->all());

        return array_values($sessionIds);
    }

    /**
     * The newest sessions of every agent, for a user's status.
     *
     * @return list<self>
     */
    public static function findNewestSessions(int $limit): array
    {
        return array_values(self::query()->newestFirst()->limit($limit)->get()->all());
    }

    /**
     * The agent's own newest sessions, for the agent's status.
     *
     * @return list<self>
     */
    public static function findNewestSessionsOfAgent(string $agentId, int $limit): array
    {
        return array_values(self::query()->ofAgents([$agentId])->newestFirst()->limit($limit)->get()->all());
    }

    /**
     * The running sessions started from one profile revision.
     *
     * @return list<self>
     */
    public static function findRunningFromRevision(ProfileKey $key, int $revision, int $limit): array
    {
        $sessions = self::query()
            ->running()
            ->fromProfileRevision($key, $revision)
            ->limit($limit)
            ->get();

        return array_values($sessions->all());
    }

    public static function findLockedForUpdate(string $sessionId): self
    {
        return self::locked()->findOrFail($sessionId);
    }

    /**
     * Locks the session's row, with its start token and agent, so a heartbeat waits for an end or a retirement.
     */
    public static function findLockedForHeartbeat(string $sessionId): self
    {
        return self::locked()->whereKey($sessionId)->with(['sessionToken', 'agent'])->firstOrFail();
    }

    /**
     * Holds the session's row shared for this transaction, so it cannot end while a change to its stack goes on.
     */
    public static function findSharedLockFor(string $sessionId): self
    {
        return self::locked()->whereKey($sessionId)->firstOrFail();
    }

    public static function hasLockedRunningTarget(StackTarget $target): bool
    {
        $running = self::locked()->runningFor($target->agentId)->whereKey($target->sessionId)->first();

        return $running !== null;
    }

    // ----------[ Scopes ]----------

    /**
     * One row for each agent.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oncePerAgent(Builder $query): void
    {
        $query->groupBy('agent_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function departing(Builder $query): void
    {
        $query->whereNotNull('departure_requested_at')->orderBy('departure_requested_at');
    }

    /**
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function ofAccounts(Builder $query, array $ids): void
    {
        $query->whereIn('account_id', $ids);
    }

    /**
     * Each account's newest sessions, at most the limit of each, newest first.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function recentOfEachAccount(Builder $query, array $ids, int $limit): void
    {
        $placed = self::query()->ofAccounts($ids)->select('*')
            ->selectRaw('row_number() over (partition by account_id order by created_at desc, id desc) as account_place');

        $query->fromSub($placed, $this->getTable())->where('account_place', '<=', $limit)
            ->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * One row per account with its count of the sessions read, as running_count.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function countedByAccount(Builder $query): void
    {
        $query->selectRaw('account_id, count(*) as running_count')->groupBy('account_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ended(Builder $query): void
    {
        $query->where('status', SessionStatus::Ended);
    }

    /**
     * Only the id of each session, as a subquery.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function staying(Builder $query): void
    {
        $query->where('status', SessionStatus::Active)->whereNull('departure_requested_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oldestFirst(Builder $query): void
    {
        $query->orderBy('created_at')->orderBy('id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ids(Builder $query): void
    {
        $query->select('id');
    }

    /**
     * The running sessions of one agent.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function runningFor(Builder $query, string $agentId): void
    {
        $query->where('agent_id', $agentId)->running();
    }

    /**
     * The running sessions whose last turn failed, most recently failed first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function failedRecentFirst(Builder $query): void
    {
        $query->running()->whereNotNull('turn_failure')->orderByDesc('updated_at')->orderByDesc('id');
    }

    /**
     * The sessions that may still act.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function running(Builder $query): void
    {
        $query->whereIn('status', array_map(fn (SessionStatus $status) => $status->value, SessionStatus::running()));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function present(Builder $query, CarbonImmutable $observedAt, PresenceWindow $window): void
    {
        $query->whereIn('status', array_map(fn (SessionStatus $status) => $status->value, SessionStatus::running()))
            ->where('last_heartbeat_at', '>', $observedAt->subSeconds($window->presenceSeconds))
            ->whereHas('sessionToken', fn (Builder $sessionToken) => $sessionToken->whereNull('revoked_at'))
            ->whereHas('agent', fn (Builder $agent) => $agent->whereNull('retired_at'));
    }

    /**
     * The sessions of the agents.
     *
     * @param  Builder<self>  $query
     * @param  array<array-key, string>|Builder<covariant Model>|Closure  $ids
     */
    #[Scope]
    protected function ofAgents(Builder $query, array|Builder|Closure $ids): void
    {
        $query->whereIn('agent_id', $ids);
    }

    /**
     * The newest session of each of the agents: its ids are ULIDs, so the greatest id of an agent is its newest.
     *
     * @param  Builder<self>  $query
     * @param  array<int, int|string>  $ids
     */
    #[Scope]
    protected function newestOfEach(Builder $query, array $ids): void
    {
        $newest = self::query()->selectRaw('max(id)')->whereIn('agent_id', $ids)->groupBy('agent_id');
        $query->whereIn('id', $newest);
    }

    /**
     * The sessions started from that revision of the profile.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function fromProfileRevision(Builder $query, ProfileKey $key, int $revision): void
    {
        $query->where('profile_key', $key->key)->where('profile_revision', $revision);
    }

    /**
     * The rows of any of the given statuses.
     *
     * @param  Builder<self>  $query
     * @param  array<array-key, SessionStatus>|Builder<covariant Model>|Closure  $statuses
     */
    #[Scope]
    protected function withAnyStatus(Builder $query, array|Builder|Closure $statuses): void
    {
        $query->whereIn('status', $statuses);
    }

    /**
     * The rows of the given agent.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofAgent(Builder $query, string $agentId): void
    {
        $query->where('agent_id', $agentId);
    }

    /**
     * The rows of any of the given ids.
     *
     * @param  Builder<self>  $query
     * @param  array<array-key, string>|Builder<covariant Model>|Closure  $ids
     */
    #[Scope]
    protected function withAnyId(Builder $query, array|Builder|Closure $ids): void
    {
        $query->whereIn('id', $ids);
    }

    /**
     * The rows of the given status.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withStatus(Builder $query, SessionStatus $status): void
    {
        $query->where('status', $status);
    }

    /**
     * The rows by created at descending.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestCreatedFirst(Builder $query): void
    {
        $query->orderByDesc('created_at');
    }

    /**
     * The rows with their sessionToken and agent loaded.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withSessionTokenAndAgent(Builder $query): void
    {
        $query->with(['sessionToken', 'agent']);
    }

    /**
     * The rows with their sessionToken loaded.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withSessionToken(Builder $query): void
    {
        $query->with('sessionToken');
    }

    /**
     * The rows with their agent loaded.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withAgent(Builder $query): void
    {
        $query->with('agent');
    }

    /**
     * The sessions that never sent a heartbeat.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function neverHadHeartbeat(Builder $query): void
    {
        $query->whereNull('last_heartbeat_at');
    }

    /**
     * The sessions whose last heartbeat came after the moment.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function heartbeatAfter(Builder $query, CarbonImmutable $moment): void
    {
        $query->where('last_heartbeat_at', '>', $moment);
    }

    /**
     * The sessions whose last heartbeat is no later than the cutoff, or that never heartbeat and were made by then.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function showedNoHeartbeatSince(Builder $query, CarbonImmutable $cutoff): void
    {
        $query->where(fn (Builder $silent) => $silent->heartbeatMissingSince($cutoff));
    }

    /**
     * Only the agent of each row, as a subquery.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function agentIds(Builder $query): void
    {
        $query->select('agent_id');
    }

    /**
     * The session whose start token hashes to the given hash.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withSessionTokenDigest(Builder $query, string $digest): void
    {
        $query->whereHas('sessionToken', fn (Builder $sessionToken) => $sessionToken->where('token_hash', $digest));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function heartbeatMissingSince(Builder $query, CarbonImmutable $cutoff): void
    {
        $query->where('last_heartbeat_at', '<=', $cutoff)
            ->orWhere(fn (Builder $neverHadHeartbeat) => $neverHadHeartbeat
                ->whereNull('last_heartbeat_at')
                ->where('created_at', '<=', $cutoff));
    }
}
