<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\SequentialRecord;
use App\Engine\Domains\RootModel;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Casts\DriverCast;
use App\Engine\Drivers\Casts\DriverEffortCast;
use App\Engine\Drivers\Casts\DriverModelCast;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Publishing\Events\PublicationEvent;
use App\Engine\Publishing\Models\AgentPublication;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\SessionSettings;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\AddressedRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Core\Agents\Data\AgentActionsData;
use Domain\Core\Agents\Data\AgentListItemData;
use Domain\Core\Agents\Data\AgentReaderData;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Data\SwitchAgentAccountData;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Dto\FamilyLink;
use Domain\Core\Agents\Dto\OccurrenceChange;
use Domain\Core\Agents\Enums\SubagentType;
use Domain\Core\Agents\Events\AgentCreated;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Agents\Events\AgentEvent;
use Domain\Core\Agents\Events\AgentMoved;
use Domain\Core\Agents\Events\AgentSwitched;
use Domain\Core\Agents\Events\AgentUpdated;
use Domain\Core\Agents\Events\SubagentLinked;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Models\Concerns\Api\AgentRelationApi;
use Domain\Core\Agents\Resources\AgentResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Override;

/**
 * The named, numbered profile of one actor: the root of the Agents domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $name
 * @property class-string<Driver> $driver
 * @property DriverModel $model
 * @property string $account_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property DriverEffort $effort
 * @property-read ClearableOption<string> $parent_id
 * @property-write string|Option<string> $parent_id
 * @property-read ClearableOption<SubagentType> $subagent_type
 * @property-write SubagentType|Option<SubagentType> $subagent_type
 * @property-read ClearableOption<string> $origin_subject
 * @property-write string|Option<string> $origin_subject
 * @property-read ClearableOption<string> $native_key
 * @property-write string|Option<string> $native_key
 * @property-read Account $account
 * @property-read Collection<int, Agent> $children
 * @property-read int|null $children_count
 * @property-read NativeOccurrence|null $nativeOccurrence
 * @property-read Collection<int, DriverRun> $openRuns
 * @property-read int|null $open_runs_count
 * @property-read Agent|null $parent
 * @property-read AgentPublication|null $publication
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> inSubject(string $subject)
 * @method static \App\Engine\Domains\ModelQuery<static> nativeChildOf(Agent $parent, string $nativeKey)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> onAccount(string $accountId)
 * @method static \App\Engine\Domains\ModelQuery<static> onDrivers(list<string> $driverKeys)
 * @method static \App\Engine\Domains\ModelQuery<static> outsideAccounts(list<string> $accountIds)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> runningInHostRun(string $runId)
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 *
 * @mixin \Eloquent
 */
#[Table('agents')]
#[SequenceNumber('number')]
#[ReloadSignal(AgentEvent::class, PublicationEvent::class)]
final class Agent extends RootModel implements ActionableRecord, AddressedRecord, ListedRecord, ReadableRecord, SequentialRecord
{
    use AgentRelationApi;
    use BelongsToOneActor;
    use MatchesNumber;
    use MatchesWords;

    /**
     * The words column.
     */
    protected const string WORDS_COLUMN = 'name';

    /**
     * @column driver class-string<\App\Engine\Drivers\Contracts\Driver>
     * @column model \App\Engine\Drivers\Contracts\DriverModel
     * @column effort \App\Engine\Drivers\Contracts\DriverEffort
     * @column subagent_type \App\Engine\Options\ClearableOption<\Domain\Core\Agents\Enums\SubagentType>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'driver' => DriverCast::class,
            'model' => DriverModelCast::class,
            'effort' => DriverEffortCast::class,
            'parent_id' => ClearableOption::class,
            'subagent_type' => ClearableOption::asCast(SubagentType::class),
            'origin_subject' => ClearableOption::class,
            'native_key' => ClearableOption::class,
        ];
    }

    /**
     * Gives a new agent its default name when it is saved, after its number is filled.
     */
    #[Override]
    protected static function booted(): void
    {
        self::creating(self::giveDefaultName(...));
    }

    // ----------[ Constructors ]----------

    /**
     * A new agent for an actor that has none yet, with the next agent number.
     *
     * @param  Actor  $actor
     * @param  Account  $account
     * @param  CreateAgentData  $data
     * @return self
     */
    public static function create(Actor $actor, Account $account, CreateAgentData $data): self
    {
        self::assertActorFree($actor);

        $agent = new self();

        $agent->setActor($actor);
        $agent->setAccount($account);

        $agent->fillFromData($data);

        $agent->save();

        $agent->raise(new AgentCreated($agent->id, $agent->actor_id, $agent->number, $agent->name));

        return $agent;
    }

    // ----------[ Mutations ]----------

    /**
     * Makes the new agent the subagent of the parent, once, in the subject and way of starting the link gives.
     */
    public function linkTo(Agent $parent, FamilyLink $link): void
    {
        $this->assertLinkable($parent);

        $this->setParent($parent);

        $this->subagent_type = $link->type;

        $this->fillColumnsFrom($link, 'originSubject', 'nativeKey');

        $this->save();

        $this->raise(new SubagentLinked($this->id, $this->actor_id, $this->number, $parent->actor_id, $link->type));
    }

    /**
     * Changes the agent's name and raises the update.
     */
    public function updateWith(UpdateAgentData $data): void
    {
        $this->assertNotNative();

        $this->fillFromData($data);

        if (! $this->isDirty()) {
            return;
        }

        $this->save();

        $this->raise(new AgentUpdated($this->id, $this->actor_id, $this->number, $this->name));
    }

    /**
     * Goes on with another account and its program from the next turn on. The session on the old program is kept, so the
     * agent can go back to it.
     */
    public function switchTo(Account $account, SwitchAgentAccountData $data): void
    {
        $this->assertNotNative();

        $this->setAccount($account);

        $this->driver = $this->driverOn($account, $data);
        $this->model = $account->provider->modelOf($data->model);
        $this->effort = $account->provider->effortOf($data->effort);

        $this->save();

        $this->raise(new AgentSwitched($this->id, $this->actor_id, $this->number, $this->name));
    }

    /**
     * Moves the agent to another account, which its next turn runs on.
     */
    public function moveTo(Account $account): void
    {
        $this->setAccount($account);
        $this->save();
        $this->raise(new AgentMoved($this->id, $this->actor_id, $this->number, $this->name));
    }

    /**
     * Records the first start of the native child, as a run of its host reported it.
     */
    public function addNativeOccurrence(Actor $hostActor, DriverRun $run, OccurrenceChange $data): NativeOccurrence
    {
        return $this->createNativeOccurrence($hostActor, $run, $data);
    }

    /**
     * Records a later report of the native child.
     */
    public function recordNativeReport(DriverRun $run, OccurrenceChange $data): void
    {
        $this->getNativeOccurrence()->recordReport($this, $run, $data);
    }

    /**
     * Marks the native child interrupted, as its host's run ended first.
     */
    public function interruptNativeOccurrence(): void
    {
        $this->getNativeOccurrence()->interrupt($this);
    }

    /**
     * Removes the agent, refusing it while a run keeps it busy unless the delete is forced, and always while it is a
     * native child still running; its actor stays.
     */
    public function deleteWith(DeleteAgentData $data): void
    {
        $this->assertNoNativeRun();
        $this->assertIdleUnlessForced($data);

        $this->delete();
    }

    /**
     * Removes the agent; its actor stays.
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new AgentDeleted($this->id, $this->actor_id, $this->number));

        return $deleted;
    }

    /**
     * Why the agent is busy, as the driver of its first open run that keeps it busy says; none while it is idle.
     *
     * @return Option<string>
     */
    public function busyNotice(): Option
    {
        foreach ($this->allOpenRuns() as $run) {
            $notice = $run->busyNotice();

            if ($notice->isDefined()) {
                return $notice;
            }
        }

        return None::create();
    }

    // ----------[ Relations ]----------

    /**
     * The runs of the agent's actor that have not ended.
     *
     * @return HasMany<DriverRun, $this>
     */
    public function openRuns(): HasMany
    {
        return $this->hasMany(DriverRun::class, 'actor_id', 'actor_id')->notEnded();
    }

    /**
     * The files the journal gives the agent, with the version it has in use.
     *
     * @return HasOne<AgentPublication, $this>
     */
    public function publication(): HasOne
    {
        return $this->hasOne(AgentPublication::class, 'actor_id', 'actor_id');
    }

    /**
     * Where the native child stands in its host's run.
     *
     * @return HasOne<NativeOccurrence, $this>
     */
    public function nativeOccurrence(): HasOne
    {
        return $this->hasOne(NativeOccurrence::class, 'child_id');
    }

    /**
     * What is kept of the agent's deleted native child with this identity, so a late report of it starts no new one.
     *
     * @param  string  $sessionDigest
     * @param  string  $occurrence
     * @return HasMany<NativeOccurrence, $this>
     */
    public function deletedNativeChildren(string $sessionDigest, string $occurrence): HasMany
    {
        return $this->hasMany(NativeOccurrence::class, 'host_actor_id', 'actor_id')
            ->withoutChild()
            ->withIdentity($sessionDigest, $occurrence);
    }

    /**
     * The account the agent runs on.
     *
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * The newest subagents of the agent, at most the limit.
     *
     * @param  int  $limit
     * @return HasMany<Agent, $this>
     */
    public function newestChildren(int $limit): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->newestNumberFirst()->limit($limit);
    }

    /**
     * The work the agent handed its subagents for one request.
     *
     * @param  string  $requestDigest
     * @return HasMany<AgentAssignment, $this>
     */
    public function assignmentsForRequest(string $requestDigest): HasMany
    {
        return $this->hasMany(AgentAssignment::class, 'parent_id')->forRequest($requestDigest);
    }

    /**
     * Every subagent of the agent.
     *
     * @return HasMany<Agent, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * The parent of the agent.
     *
     * @return BelongsTo<Agent, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the agent's program signs in with a login of the account's provider.
     */
    public function runsOn(Account $account): bool
    {
        return $this->provider()->key() === $account->provider->key();
    }

    /**
     * Whether the agent works on a local account, the login on its owner's own machine.
     */
    public function isLocal(): bool
    {
        return $this->account->isLocal();
    }

    /**
     * Whether the agent's own program started it, so the journal only observes it.
     */
    public function isNative(): bool
    {
        return $this->subagent_type->filter(self::isNativeType(...))->isDefined();
    }

    // ----------[ Getters ]----------

    /**
     * The name people see: a subagent's name with its number, as subagents of one type share a name.
     */
    public function familyLabel(): string
    {
        if ($this->subagent_type->isEmpty()) {
            return $this->name;
        }

        return __('agents.model.agent.family_label', ['name' => $this->name, 'number' => $this->number]);
    }

    /**
     * The agent's parent while it is there; none for an agent without one or whose parent was deleted.
     *
     * @return Option<Agent>
     */
    public function findParent(): Option
    {
        return $this->parent_id->flatMap(self::agentWithId(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function address(): string
    {
        return route('agents.show', $this->id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openLabel(): string
    {
        return __('agents.addressed_record.open_label');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): AgentResource
    {
        return AgentResource::from($this);
    }

    /**
     * The agent with its driver, its model and the actor it is the profile of.
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return AgentReaderData::from($this);
    }

    /**
     * An agent as an item of the agents list, with its number and name.
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return AgentListItemData::from($this);
    }

    /**
     * How the agent runs a turn in an inbox: its driver, account, model and effort, in the folder it works in, with the
     * folders mounted for it.
     *
     * @param  string  $inboxId
     * @param  string  $workingFolder
     * @param  list<Mount>  $mounts
     * @return SessionSettings
     */
    public function sessionSettingsFor(string $inboxId, string $workingFolder, array $mounts): SessionSettings
    {
        return new SessionSettings(
            $this->driver,
            $this->account_id,
            $this->model,
            $this->effort,
            $workingFolder,
            $inboxId,
            $mounts,
        );
    }

    /**
     * The models the agent's program offers, in the order it offers them.
     *
     * @return list<DriverModel>
     */
    public function offeredModels(): array
    {
        return $this->provider()->models();
    }

    /**
     * The efforts the agent's program offers, in the order it offers them.
     *
     * @return list<DriverEffort>
     */
    public function offeredEfforts(): array
    {
        return $this->provider()->efforts();
    }

    /**
     * The agent's actions, the same in its list item's menu and on its reader.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return AgentActionsData::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a delete that is not forced while a run keeps the agent busy.
     */
    private function assertIdleUnlessForced(DeleteAgentData $data): void
    {
        if ($data->force) {
            return;
        }

        foreach ($this->busyNotice() as $reason) {
            throw AgentRefused::busy($this->name, $reason);
        }
    }

    /**
     * Refuses a native child that is still running in its host's run.
     */
    private function assertNoNativeRun(): void
    {
        foreach ($this->findNativeOccurrence() as $occurrence) {
            if ($occurrence->isRunning()) {
                throw AgentRefused::runningInHost($this->name);
            }
        }
    }

    /**
     * Refuses a change of a native child, whose settings the journal only observes.
     */
    private function assertNotNative(): void
    {
        if ($this->isNative()) {
            throw AgentRefused::observedOnly($this->name);
        }
    }

    /**
     * Refuses a parent the agent cannot have: itself, or a second one.
     */
    private function assertLinkable(Agent $parent): void
    {
        if ($this->subagent_type->isDefined() || $this->is($parent)) {
            throw AgentRefused::invalidParent();
        }
    }

    /**
     * Refuses an actor that is an agent already.
     */
    private static function assertActorFree(Actor $actor): void
    {
        if (self::query()->forActor($actor)->exists()) {
            throw AgentRefused::actorAlreadyUsed($actor->getKey());
        }
    }

    // ----------[ Internals ]----------

    /**
     * Names a new agent that was given no name after its number, once the number is filled.
     */
    private static function giveDefaultName(self $agent): void
    {
        if ($agent->hasAttribute('name')) {
            return;
        }

        $isLocal = ! $agent->driver::worksInAgentContainer();
        $nameKey = $isLocal ? 'agents.model.agent.default_local_name' : 'agents.model.agent.default_name';

        $agent->name = __($nameKey, ['number' => $agent->number]);
    }

    /**
     * The driver the agent works on once it moves to the account: the journal's own on a handover, else the one its
     * driver keeps there; refused when its driver cannot work on that account.
     *
     * @param  Account  $account
     * @param  SwitchAgentAccountData  $data
     * @return class-string<Driver>
     */
    private function driverOn(Account $account, SwitchAgentAccountData $data): string
    {
        if ($data->isHandover) {
            return $account->provider->agentDriver();
        }

        return $this->driver::driverOn($account)
            ->getOrThrow(AgentRefused::accountUnusable($this->name, $account->label));
    }

    /**
     * The agent with the id, while it is there.
     *
     * @param  string  $agentId
     * @return Option<Agent>
     */
    private static function agentWithId(string $agentId): Option
    {
        return self::query()->whereKey($agentId)->option();
    }

    /**
     * Whether the type is that of a subagent its parent's own program started.
     */
    private static function isNativeType(SubagentType $type): bool
    {
        return $type->is(SubagentType::Native);
    }

    /**
     * The provider whose program the agent's driver runs.
     */
    private function provider(): AccountProvider
    {
        $provider = $this->driver::provider();

        return new $provider();
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the subagents started in the subject.
     *
     * @param  Builder<self>  $query
     * @param  string  $subject
     */
    #[Scope]
    protected function inSubject(Builder $query, string $subject): void
    {
        $query->where('origin_subject', $subject);
    }

    /**
     * Limits the query to the native child of the parent the driver reports by the key.
     *
     * @param  Builder<self>  $query
     * @param  Agent  $parent
     * @param  string  $nativeKey
     */
    #[Scope]
    protected function nativeChildOf(Builder $query, Agent $parent, string $nativeKey): void
    {
        $query->where('parent_id', $parent->id)->where('native_key', $nativeKey);
    }

    /**
     * Limits the query to the native children still running in the host's run.
     *
     * @param  Builder<self>  $query
     * @param  string  $runId
     */
    #[Scope]
    protected function runningInHostRun(Builder $query, string $runId): void
    {
        $query->whereHas('nativeOccurrence', static fn (Builder $occurrences): Builder => $occurrences->runningIn($runId));
    }

    /**
     * Limits the agents to those on one of the drivers, by their keys.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $driverKeys
     * @return void
     */
    #[Scope]
    protected function onDrivers(Builder $query, array $driverKeys): void
    {
        $query->whereIn('driver', $driverKeys);
    }

    /**
     * Limits the query to the agents of the actors.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function forActorIds(Builder $query, array $actorIds): void
    {
        $query->whereIn('actor_id', $actorIds);
    }

    /**
     * Limits the query to the agents whose account is none of these, such as one that was deleted.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $accountIds
     */
    #[Scope]
    protected function outsideAccounts(Builder $query, array $accountIds): void
    {
        $query->whereNotIn('account_id', $accountIds);
    }

    /**
     * Limits the query to the agents on the account.
     *
     * @param  Builder<self>  $query
     * @param  string  $accountId
     */
    #[Scope]
    protected function onAccount(Builder $query, string $accountId): void
    {
        $query->where('account_id', $accountId);
    }
}
