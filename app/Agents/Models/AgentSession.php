<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Actors\PresenceWindow;
use App\Agents\Events\SessionDepartureRequested;
use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\Concerns\Api\AgentSessionRelationApi;
use App\Agents\Models\Concerns\HasSessionStack;
use App\Agents\Resources\AgentSessionResource;
use App\Drivers\DriverKey;
use App\Drivers\Dtos\AgentRun;
use App\Mcp\Concerns\Linkable;
use App\Mcp\Models\RetainedPage;
use App\Models\Support\Accessor;
use App\Models\Support\AgentSessionScope;
use App\Models\Support\Attributes\ResolverNarrowing;
use App\Models\Support\Casts\StringValueCast;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalBuilder;
use App\Models\Support\JournalModel;
use App\Projects\Models\HostMachineFolder;
use App\Records\RecordMetadata;
use App\Sessions\Data\SessionProjectVersion;
use App\Sessions\Dtos\SessionOptions;
use App\Sessions\Dtos\StartPolicy;
use App\Sessions\Dtos\StopIdentity;
use App\Sessions\Enums\SessionStatus;
use App\Sessions\Enums\StopVerificationStatus;
use App\Sessions\Enums\TurnStatus;
use App\Sessions\Events\AgentSessionEnded;
use App\Sessions\Events\AgentSessionHeartbeatRecorded;
use App\Sessions\Events\SessionClosed;
use App\Sessions\Events\SessionOpened;
use App\Sessions\Events\SessionSettingsChanged;
use App\Sessions\Events\SessionSkillsHanded;
use App\Sessions\Events\SessionTurnChanged;
use App\Sessions\Events\TerminalSessionRegistered;
use App\Sessions\Models\SessionDriver;
use App\Sessions\Models\SessionPolicy;
use App\Sessions\Models\SessionProject;
use App\Sessions\Models\SessionSwitch;
use App\Sessions\Models\SessionToken;
use App\Sessions\Models\SessionTurn;
use App\Sessions\Models\StopVerification;
use App\Sessions\Support\StartProfileKey;
use App\Sessions\Support\StartProfilePin;
use App\Skills\Data\StartProfile;
use App\Skills\Models\SkillGeneration;
use App\Skills\Models\SkillReadEntry;
use App\States\Data\StackTarget;
use App\Support\Concerns\OrdersById;
use App\Support\IdList;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use PhpOption\Option;

/**
 * @property string $id
 * @property string $agent_id
 * @property DriverKey $driver_key
 * @property string $account_id
 * @property string $model
 * @property string $effort
 * @property StartProfileKey|null $profile_key
 * @property int|null $profile_revision
 * @property string|null $skill_generation_id
 * @property list<string> $skill_keys
 * @property string|null $container_id
 * @property TurnStatus $turn_status
 * @property SessionStatus $status
 * @property CarbonImmutable|null $ended_at
 * @property CarbonImmutable|null $last_heartbeat_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $departure_requested_at
 * @property string|null $turn_failure
 * @property string|null $host_machine_folder_id
 * @property string|null $terminal_name
 * @property-read Agent $agent
 * @property-read Collection<int, AgentRestart> $agentRestarts
 * @property-read int|null $agent_restarts_count
 * @property-read AgentStackRecord|null $authorizedStack
 * @property-read SessionDriver|null $driver
 * @property-read Collection<int, SessionTurn> $failedTurns
 * @property-read int|null $failed_turns_count
 * @property-read Option<StartPolicy> $frozen_policy
 * @property-read HostMachineFolder|null $hostMachineFolder
 * @property-read SessionTurn|null $latestTurn
 * @property-read SessionTurn|null $liveTurn
 * @property-read SessionOptions $options
 * @property-read Collection<int, StopVerification> $passedUncertifiedStopVerifications
 * @property-read int|null $passed_uncertified_stop_verifications_count
 * @property-read SessionPolicy|null $policy
 * @property-read Collection<int, SessionProject> $projects
 * @property-read int|null $projects_count
 * @property-read RecordMetadata $record_metadata
 * @property-read Collection<int, RetainedPage> $retainedPages
 * @property-read int|null $retained_pages_count
 * @property-read SessionToken|null $sessionToken
 * @property-read SkillGeneration|null $skillGeneration
 * @property-read Collection<int, SkillReadEntry> $skillReadEntries
 * @property-read int|null $skill_read_entries_count
 * @property-read AgentStackRecord|null $stack
 * @property-read Collection<int, StopVerification> $stopVerifications
 * @property-read int|null $stop_verifications_count
 * @property-read SessionSwitch|null $switch
 * @property-read StackTarget $target
 * @property-read Collection<int, SessionTurn> $turns
 * @property-read int|null $turns_count
 * @property-read Collection<int, SessionTurn> $unwatchedTurns
 * @property-read int|null $unwatched_turns_count
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class AgentSession extends JournalModel implements RootModel
{
    use AgentSessionRelationApi;
    use HasSessionStack;
    use Linkable;
    use OrdersById;

    /**
     * The most sessions an agent's session history shows.
     */
    public const int HISTORY_MAXIMUM = 100;

    /**
     * The most running sessions of an agent a stack reads at once.
     */
    public const int RUNNING_READ = 20;

    /**
     * The most characters of a failed turn's reason a session keeps.
     */
    private const int TURN_FAILURE_LIMIT = 500;

    /**
     * The most sessions one revocation stops at once; a later revocation fact stops the rest.
     */
    public const int REVOCATION_BATCH = 100;

    /**
     * The most departing sessions one pass stops.
     */
    private const int MOST_DEPARTING = 100;

    private const int MOST_IDLE_DRIVERS = 100;

    private const int MOST_STOPPING_DRIVERS = 100;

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
            'profile_key' => StringValueCast::class.':'.StartProfileKey::class,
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
     * A new session of the agent on the driver and account, with the model and effort chosen and its profile pinned
     * when it has one; its stack opens on the base states once it is saved.
     */
    public static function create(Agent $agent, SessionOptions $options, StartProfilePin|null $pin = null): self
    {
        $session = new self();
        $session->setOpening($agent, $options, $pin);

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

    /**
     * Whether the session ended or was asked to leave, so its kept driver takes no further turn.
     */
    public function isLeaving(): bool
    {
        return $this->hasEnded() || $this->isDeparting();
    }

    public function isActive(): bool
    {
        return $this->status->isRunning();
    }

    /**
     * Whether this is the target's session and it runs.
     */
    public function isActiveFor(StackTarget $target): bool
    {
        return $this->agent_id === $target->agentId && $this->isActive();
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

    // ----------[ Getters ]----------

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

    /**
     * The numbered page the session kept under this id, none when it kept no such page.
     *
     * @return Option<RetainedPage>
     */
    public function retainedPageOf(string $pageId): Option
    {
        $found = $this->retainedPages()->find($pageId);

        return Option::fromValue($found);
    }

    /**
     * The attempt of the session's stop with this id, none before the stop opened one.
     *
     * @return Option<StopVerification>
     */
    public function stopVerificationOf(string $stopId): Option
    {
        $stop = new StopIdentity($this->id, $stopId);

        return Option::fromValue($this->stopVerifications()->ofStopInAnySession($stop)->first());
    }

    /**
     * What the container of the turn runs as: the turn's credentials, else the session's account, and the session's
     * agent.
     */
    public function runFor(SessionTurn $turn): AgentRun
    {
        $credentials = $turn->credential_folder ?? $this->account_id;

        return new AgentRun($credentials, $this->agent_id, $this->id);
    }

    // ----------[ Accessors ]----------

    /**
     * The start policy the session runs under, as its start froze it; none for a session the journal did not start.
     *
     * @return Attribute<Option<StartPolicy>, never>
     */
    protected function frozenPolicy(): Attribute
    {
        return Accessor::get(fn () => Option::fromValue($this->policy?->policy));
    }

    /**
     * What the session runs on, for a session that follows it.
     *
     * @return Attribute<SessionOptions, never>
     */
    protected function options(): Attribute
    {
        return Accessor::get($this->sessionOptions(...));
    }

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
     * What the session's successor runs on, while a switch waits for the session to stop.
     *
     * @return HasOne<SessionSwitch, $this>
     */
    public function switch(): HasOne
    {
        return $this->hasOne(SessionSwitch::class, 'session_id');
    }

    /**
     * The session's kept driver, when its turns run on one.
     *
     * @return HasOne<SessionDriver, $this>
     */
    public function driver(): HasOne
    {
        return $this->hasOne(SessionDriver::class, 'session_id');
    }

    /**
     * The projects the session works in.
     *
     * @return HasMany<SessionProject, $this>
     */
    public function projects(): HasMany
    {
        return $this->hasMany(SessionProject::class, 'session_id');
    }

    /**
     * Whether the session holds the project now: admitted and not released.
     */
    public function holdsProject(string $projectId): bool
    {
        return $this->projects()->holding($projectId)->exists();
    }

    /**
     * Whether the session still holds the project at exactly this version of its record.
     */
    public function holdsProjectVersion(SessionProjectVersion $version): bool
    {
        $projects = $this->projects()->holding($version->projectId)->whereKey($version->recordId);

        return $projects->atRevision($version->revision)->exists();
    }

    /**
     * Every turn the session has taken.
     *
     * @return HasMany<SessionTurn, $this>
     */
    public function turns(): HasMany
    {
        return $this->hasMany(SessionTurn::class, 'session_id');
    }

    /**
     * The policy frozen for the session when it started.
     *
     * @return HasOne<SessionPolicy, $this>
     */
    public function policy(): HasOne
    {
        return $this->hasOne(SessionPolicy::class, 'session_id');
    }

    public function hasFrozenPolicy(): bool
    {
        return $this->policy()->exists();
    }

    /**
     * Whether a turn of the session was ever admitted, so it took its projects.
     */
    public function hasTakenTurns(): bool
    {
        return $this->turns()->exists();
    }

    /**
     * The session's running turns whose watch stopped a minute or more ago.
     *
     * @return HasMany<SessionTurn, $this>
     */
    public function unwatchedTurns(): HasMany
    {
        $before = CarbonImmutable::now()->subMinute();

        return $this->turns()->unwatchedSince($before);
    }

    /**
     * The session's kept driver while this generation of it runs, from the loaded driver.
     *
     * @return Option<SessionDriver>
     */
    public function driverIn(string $generation): Option
    {
        $driver = Option::fromValue($this->driver);

        return $driver->filter(static fn (SessionDriver $found) => $found->generation === $generation);
    }

    /**
     * The session's kept driver while this generation of it still runs: starting, ready or in a turn.
     *
     * @return Option<SessionDriver>
     */
    public function runningDriverIn(string $generation): Option
    {
        $driver = Option::fromValue($this->driver);

        return $driver->filter(static fn (SessionDriver $found) => $found->isRunningIn($generation));
    }

    /**
     * The session's kept driver while this generation of it was told to stop and its container is not yet gone.
     *
     * @return Option<SessionDriver>
     */
    public function stoppingDriverIn(string $generation): Option
    {
        $driver = Option::fromValue($this->driver);

        return $driver->filter(static fn (SessionDriver $found) => $found->isStoppingIn($generation));
    }

    /**
     * The session's kept driver while this generation of it is starting.
     *
     * @return Option<SessionDriver>
     */
    public function startingDriverIn(string $generation): Option
    {
        $driver = Option::fromValue($this->driver);

        return $driver->filter(static fn (SessionDriver $found) => $found->isStartingIn($generation));
    }

    /**
     * The session's kept driver while this generation of it is ready for a turn.
     *
     * @return Option<SessionDriver>
     */
    public function readyDriverIn(string $generation): Option
    {
        $driver = Option::fromValue($this->driver);

        return $driver->filter(static fn (SessionDriver $found) => $found->isReadyIn($generation));
    }

    /**
     * The session's kept driver while this generation of it runs the turn.
     *
     * @return Option<SessionDriver>
     */
    public function driverRunning(string $generation, string $turnId): Option
    {
        $driver = Option::fromValue($this->driver);

        return $driver->filter(static fn (SessionDriver $found) => $found->runsTurn($generation, $turnId));
    }

    /**
     * The session's turn of that id, none when the session has no such turn.
     *
     * @return Option<SessionTurn>
     */
    public function turnOf(string $turnId): Option
    {
        $found = $this->turns()->find($turnId);

        return Option::fromValue($found);
    }

    /**
     * The session's turn that is reserved or running.
     *
     * @return HasOne<SessionTurn, $this>
     */
    public function liveTurn(): HasOne
    {
        return $this->hasOne(SessionTurn::class, 'session_id')->whereNotNull('live_session_claim');
    }

    /**
     * The session's turns that failed, oldest first.
     *
     * @return HasMany<SessionTurn, $this>
     */
    public function failedTurns(): HasMany
    {
        return $this->hasMany(SessionTurn::class, 'session_id')->whereNotNull('failure')->oldest('id');
    }

    /**
     * The session's newest turn.
     *
     * @return HasOne<SessionTurn, $this>
     */
    public function latestTurn(): HasOne
    {
        return $this->hasOne(SessionTurn::class, 'session_id')->latestOfMany('id');
    }

    /**
     * The linked folder on another machine a terminal session runs in, while it stays linked.
     *
     * @return BelongsTo<HostMachineFolder, $this>
     */
    public function hostMachineFolder(): BelongsTo
    {
        return $this->belongsTo(HostMachineFolder::class)->acrossActors()->linked();
    }

    /**
     * @return BelongsTo<Agent, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    /**
     * The skill generation the session's skills were last handed from.
     *
     * @return BelongsTo<SkillGeneration, $this>
     */
    public function skillGeneration(): BelongsTo
    {
        return $this->belongsTo(SkillGeneration::class);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a session that started before its policy was frozen.
     *
     * @phpstan-assert !null $this->policy
     *
     * @throws StartRefused
     */
    public function assertPolicyFrozen(): void
    {
        if ($this->policy === null) {
            throw StartRefused::withoutFrozenPolicy($this->id);
        }
    }

    // ----------[ Internals ]----------

    private function sessionOptions(): SessionOptions
    {
        return new SessionOptions($this->driver_key, $this->account_id, $this->model, $this->effort);
    }

    private function setOpening(Agent $agent, SessionOptions $options, StartProfilePin|null $pin): void
    {
        $this->agent_id = $agent->id;
        $this->driver_key = $options->driver;
        $this->account_id = $options->accountId;
        $this->model = $options->model;
        $this->effort = $options->effort;
        $this->profile_key = $pin?->key;
        $this->profile_revision = $pin?->revision;
        $this->status = SessionStatus::Active;
        $this->turn_status = TurnStatus::Idle;
    }

    // ----------[ Scopes ]----------

    /**
     * Sessions whose kept driver runs a generation.
     */
    #[Scope, ResolverNarrowing]
    protected function withRunningDriver(Builder $query): void
    {
        $query->whereHas('driver', static fn (Builder $driver) => $driver->running());
    }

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
    #[Scope, ResolverNarrowing]
    protected function havingUnwatchedTurns(Builder $query): void
    {
        $query->has('unwatchedTurns');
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
     * The running sessions asked to leave, oldest request first, as many as one pass stops.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function departingBatch(Builder $query): void
    {
        $query->running()->departing()->limit(self::MOST_DEPARTING);
    }

    /**
     * The sessions whose kept driver idled to its deadline by now, as many as one pass stops.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function idleDriverBatch(Builder $query): void
    {
        $query->whereHas('driver', static fn (Builder $driver) => $driver->idleDue())->limit(self::MOST_IDLE_DRIVERS);
    }

    /**
     * The sessions whose kept driver was told to stop and whose container removal is due now, as many as one pass
     * removes.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function stoppingDriverBatch(Builder $query): void
    {
        $query->whereHas('driver', static fn (Builder $driver) => $driver->removalDue())
            ->limit(self::MOST_STOPPING_DRIVERS);
    }

    /**
     * @param  Builder<self>  $query
     * @param  string|list<string>  ...$ids
     */
    #[Scope, ResolverNarrowing]
    protected function ofAccounts(Builder $query, array|string ...$ids): void
    {
        $flatIds = IdList::flatten($ids);

        $query->whereIn('account_id', $flatIds);
    }

    /**
     * Each account's newest sessions, at most the limit of each, newest first.
     *
     * @param  Builder<self>  $query
     * @param  string|list<string>  ...$ids
     */
    #[Scope, ResolverNarrowing]
    protected function recentOfEachAccount(Builder $query, int $limit, array|string ...$ids): void
    {
        $flatIds = IdList::flatten($ids);

        $placed = self::query()->ofAccounts($flatIds)->select('*')
            ->selectPositionInGroup('account_place', 'account_id', ['created_at' => 'desc', 'id' => 'desc']);

        $query->fromSub($placed, $this->getTable())->where('account_place', '<=', $limit)
            ->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * One row per account with its count of the sessions read, as running_count.
     *
     * @param  JournalBuilder<self>  $query
     */
    #[Scope]
    protected function countedByAccount(JournalBuilder $query): void
    {
        $query->select('account_id')->selectCount('running_count')->groupBy('account_id');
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
    #[Scope, ResolverNarrowing]
    protected function holdingProject(Builder $query, string $projectId): void
    {
        $query->whereHas('projects', fn (Builder $projects) => $projects->holding($projectId));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function withTakenTurns(Builder $query): void
    {
        $query->has('turns');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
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
     * A bounded batch of the sessions holding a passed stop attempt that is not certified yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function holdingPassedUncertifiedStops(Builder $query): void
    {
        $query->whereHas('passedUncertifiedStopVerifications')->limit(StopVerification::CERTIFICATION_BATCH_LIMIT);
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
     * The agent's live session: its newest running one.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function liveForAgent(Builder $query, string $agentId): void
    {
        $query->runningFor($agentId)->newestFirst()->limit(1);
    }

    /**
     * The running sessions of one agent.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function runningFor(Builder $query, string $agentId): void
    {
        $query->where('agent_id', $agentId)->running();
    }

    /**
     * The sessions oldest first, as many as a stack reads.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function firstRunningBatch(Builder $query): void
    {
        $query->oldestFirst()->limit(self::RUNNING_READ);
    }

    /**
     * The running sessions of one agent, oldest first, as many as a stack reads.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function runningBatchFor(Builder $query, string $agentId): void
    {
        $query->runningFor($agentId)->oldestFirst()->limit(self::RUNNING_READ);
    }

    /**
     * The running sessions of the agents that are active members of the inbox.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function runningInInbox(Builder $query, string $inboxId): void
    {
        $query->running()->whereHas('agent', static fn (Builder $agent) => $agent->activeMemberOfInbox($inboxId));
    }

    /**
     * Every session of any actor that took turns since the moment, each with the count of those turns as turns_since.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function countingTurnsSince(Builder $query, CarbonImmutable $moment): void
    {
        $query->whereHas('turns', static fn (Builder $turns) => $turns->createdSince($moment))
            ->withCount(['turns as turns_since' => static fn (Builder $turns) => $turns->createdSince($moment)]);
    }

    /**
     * The running sessions whose last turn failed, most recently failed first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function failedRecentFirst(Builder $query): void
    {
        $query->running()->whereNotNull('turn_failure')->orderByDesc('updated_at')->orderByDesc('id');
    }

    /**
     * The sessions that may still act.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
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
     * The sessions of the agents that are or were members of the inboxes.
     *
     * @param  Builder<self>  $query
     * @param  string|list<string>  ...$ids
     */
    #[Scope, ResolverNarrowing]
    protected function ofInboxMembers(Builder $query, array|string ...$ids): void
    {
        $flatIds = IdList::flatten($ids);

        $query->whereHas('agent.inboxMemberships', static fn (Builder $memberships) => $memberships->forInboxes($flatIds));
    }

    /**
     * The newest session of each of the agents: its ids are ULIDs, so the greatest id of an agent is its newest.
     *
     * @param  Builder<self>  $query
     * @param  array<int, int|string>  $ids
     */
    #[Scope]
    protected function newestOfEach(Builder $query, array|string ...$ids): void
    {
        $flatIds = IdList::flatten($ids);

        $newest = self::query()->selectMax('id', 'newest_id')->whereIn('agent_id', $flatIds)->groupBy('agent_id');
        $query->whereIn('id', $newest);
    }

    /**
     * The sessions started from that revision of the profile.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function fromStartRevision(Builder $query, StartProfileKey $key, int $revision): void
    {
        $query->where('profile_key', $key->key)->where('profile_revision', $revision);
    }

    /**
     * A batch of the running sessions started from that revision of the profile.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function revocationBatch(Builder $query, StartProfileKey $key, int $revision): void
    {
        $query->running()->fromStartRevision($key, $revision)->limit(self::REVOCATION_BATCH);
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
    #[Scope, ResolverNarrowing]
    protected function ofAgent(Builder $query, string $agentId): void
    {
        $query->where('agent_id', $agentId);
    }

    /**
     * The agent's sessions, newest first, as many as its history shows.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function historyOf(Builder $query, string $agentId): void
    {
        $query->ofAgent($agentId)->newestFirst()->limit(self::HISTORY_MAXIMUM);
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
    #[Scope, ResolverNarrowing]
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

    /**
     * The agent restarts of the record.
     *
     * @return HasMany<AgentRestart, $this>
     */
    public function agentRestarts(): HasMany
    {
        return $this->hasMany(AgentRestart::class, 'session_id');
    }

    /**
     * The skill read entries of the record.
     *
     * @return HasMany<SkillReadEntry, $this>
     */
    public function skillReadEntries(): HasMany
    {
        return $this->hasMany(SkillReadEntry::class, 'session_id');
    }

    /**
     * The numbered pages the session's calls kept to continue later.
     *
     * @return HasMany<RetainedPage, $this>
     */
    public function retainedPages(): HasMany
    {
        return $this->hasMany(RetainedPage::class, 'session_id');
    }

    /**
     * The attempts of the session's stops.
     *
     * @return HasMany<StopVerification, $this>
     */
    public function stopVerifications(): HasMany
    {
        return $this->hasMany(StopVerification::class, 'session_id');
    }

    /**
     * The session's attempts that passed and are not certified yet, oldest first.
     *
     * @return HasMany<StopVerification, $this>
     */
    public function passedUncertifiedStopVerifications(): HasMany
    {
        return $this->hasMany(StopVerification::class, 'session_id')
            ->withoutGlobalScope(AgentSessionScope::class)
            ->inState(StopVerificationStatus::Passed)
            ->uncertified()
            ->oldestFirst();
    }
}
