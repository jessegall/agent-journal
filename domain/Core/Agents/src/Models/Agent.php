<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Models;

use App\Engine\Actors\Concerns\ActsAsActor;
use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\UserActorType;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\AddressedRecord;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Drivers\Accounts\Exceptions\DriverSettingRefused;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Casts\DriverCast;
use App\Engine\Drivers\Casts\DriverEffortCast;
use App\Engine\Drivers\Casts\DriverModelCast;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\Contracts\NativeDriver;
use App\Engine\Drivers\Contracts\RelayDriver;
use App\Engine\Drivers\Data\CopyLagData;
use App\Engine\Drivers\Enums\RunLifetime;
use App\Engine\Drivers\Subagents\NativeSubagentData;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\Dto\WorkingFolder;
use App\Engine\Publishing\Events\PublicationEvent;
use App\Engine\Publishing\InternalAgentReader;
use App\Engine\Publishing\Models\AgentPublication;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Contracts\TransferableRecord;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\Exceptions\TransferRefused;
use App\Engine\Records\Models\RecordShare;
use App\Engine\Records\RecordOwnerFilter;
use App\Engine\Records\RecordReference;
use App\Engine\Reflection\Reflector;
use App\Engine\Search\Attributes\FoundAs;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\SessionSettings;
use App\Engine\Settings\AppEnvironment;
use App\Engine\Shell\Models\Process;
use App\Enums\Icon;
use App\Http\Attributes\LeadingActionSignal;
use App\Http\Attributes\SettingSignal;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Carbon\CarbonInterface;
use Domain\Core\Agents\Data\AgentActionsData;
use Domain\Core\Agents\Data\AgentListItemData;
use Domain\Core\Agents\Data\AgentReaderData;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Data\GoOnAfterStopData;
use Domain\Core\Agents\Data\MoveBusyTurnData;
use Domain\Core\Agents\Data\StoppedAlongData;
use Domain\Core\Agents\Data\SwitchAgentAbilitiesData;
use Domain\Core\Agents\Data\SwitchAgentAccountData;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Data\UsedChoiceData;
use Domain\Core\Agents\Dto\FamilyLink;
use Domain\Core\Agents\Dto\GoalCandidate;
use Domain\Core\Agents\Dto\OccurrenceChange;
use Domain\Core\Agents\Dto\WorkProgress;
use Domain\Core\Agents\Enums\AgentStartType;
use Domain\Core\Agents\Enums\MainAgentStatus;
use Domain\Core\Agents\Events\AgentAbilitiesSwitched;
use Domain\Core\Agents\Events\AgentAccountChosen;
use Domain\Core\Agents\Events\AgentBranchChanged;
use Domain\Core\Agents\Events\AgentChoiceTaken;
use Domain\Core\Agents\Events\AgentCompactWindowTaken;
use Domain\Core\Agents\Events\AgentCopyLagChanged;
use Domain\Core\Agents\Events\AgentCopySizeChanged;
use Domain\Core\Agents\Events\AgentCreated;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Agents\Events\AgentDismissed;
use Domain\Core\Agents\Events\AgentEvent;
use Domain\Core\Agents\Events\AgentGoesOnAfterStop;
use Domain\Core\Agents\Events\AgentInheritedSizeChanged;
use Domain\Core\Agents\Events\AgentLinked;
use Domain\Core\Agents\Events\AgentModelReported;
use Domain\Core\Agents\Events\AgentMoved;
use Domain\Core\Agents\Events\AgentProcessesStopped;
use Domain\Core\Agents\Events\AgentReturned;
use Domain\Core\Agents\Events\AgentStoppedWithAnother;
use Domain\Core\Agents\Events\AgentStopRequested;
use Domain\Core\Agents\Events\AgentSwitched;
use Domain\Core\Agents\Events\AgentTakesTasksAgain;
use Domain\Core\Agents\Events\AgentUpdated;
use Domain\Core\Agents\Events\BusyTurnMoved;
use Domain\Core\Agents\Events\NativeAgentSettingsTaken;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Models\Concerns\Api\AgentRelationApi;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Support\AgentNameChooser;
use Domain\Core\Agents\Support\PageAccountRelation;
use Domain\Core\Inboxes\Attributes\Mentionable;
use Domain\Core\Inboxes\Enums\ColumnMatch;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Override;

/**
 * The named, numbered profile of one actor: the root of the Agents domain.
 *
 * @implements ApiRecordProvider<AgentResource>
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
 * @property ClearableOption<string> $parent_id
 * @property ClearableOption<AgentStartType> $start_type
 * @property ClearableOption<string> $origin_subject
 * @property ClearableOption<string> $native_key
 * @property ClearableOption<string> $branch
 * @property ClearableOption<string> $role
 * @property bool $is_dismissed
 * @property ClearableOption<string> $owner_actor_id
 * @property int $compact_window
 * @property ClearableOption<UsedChoiceData> $used_choice
 * @property ClearableOption<CopyLagData> $copy_lag
 * @property bool $is_kept
 * @property ClearableOption<int> $copy_bytes
 * @property ClearableOption<int> $used_compact_window
 * @property bool $is_choice_by_hand
 * @property bool $takes_new_tasks
 * @property bool $starts_agents
 * @property bool $answers_child_questions
 * @property ClearableOption<string> $reported_model
 * @property bool $hears_journal_errors
 * @property bool $is_news_untaken
 * @property ClearableOption<UsedChoiceData> $next_choice
 * @property ClearableOption<UsedChoiceData> $previous_choice
 * @property ClearableOption<string> $stopped_with_actor_id
 * @property array<string, string> $stopped_processes
 * @property class-string<Driver> $last_run_driver
 * @property-read Account $account
 * @property-read \App\Engine\Actors\Models\Actor $actor
 * @property-read AgentAssignment|null $assignment
 * @property-read Collection<int, Agent> $children
 * @property-read int|null $children_count
 * @property-read Collection<int, DriverRun> $cutShortRuns
 * @property-read int|null $cut_short_runs_count
 * @property-read NativeOccurrence|null $nativeOccurrence
 * @property-read Collection<int, DriverRun> $openRuns
 * @property-read int|null $open_runs_count
 * @property-read Agent|null $parent
 * @property-read AgentPublication|null $publication
 * @property-read Collection<int, DriverRun> $runs
 * @property-read int|null $runs_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> ableToWork()
 * @method static \App\Engine\Domains\ModelQuery<static> above(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> below(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> busyOrAmong(list<string> $waitingActorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> countedByAccount()
 * @method static \App\Engine\Domains\ModelQuery<static> droppedOut()
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forStandings()
 * @method static \App\Engine\Domains\ModelQuery<static> givenWorkBy(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> givenWorkIn(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> hearingJournalErrors()
 * @method static \App\Engine\Domains\ModelQuery<static> holdingTerms(list<string> $attributes, \App\Engine\Search\Dto\SearchTerms $terms)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> inSubject(string $subject)
 * @method static \App\Engine\Domains\ModelQuery<static> largestCopyFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> lineOf(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> listed()
 * @method static \App\Engine\Domains\ModelQuery<static> main()
 * @method static \App\Engine\Domains\ModelQuery<static> mayFitAccount(\App\Engine\Drivers\Accounts\Models\Account $account)
 * @method static \App\Engine\Domains\ModelQuery<static> named(string $name)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> namedOrActingAs(string $words, list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> native()
 * @method static \App\Engine\Domains\ModelQuery<static> nativeGiversOf(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> onAccount(string $accountId)
 * @method static \App\Engine\Domains\ModelQuery<static> onAccounts(list<string> $accountIds)
 * @method static \App\Engine\Domains\ModelQuery<static> ownedBy(string $ownerActorId)
 * @method static \App\Engine\Domains\ModelQuery<static> parentOf(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> possiblyAtWork(list<string> $waitingActorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> retained()
 * @method static \App\Engine\Domains\ModelQuery<static> runningInRuns(list<string> $runIds)
 * @method static \App\Engine\Domains\ModelQuery<static> spent()
 * @method static \App\Engine\Domains\ModelQuery<static> started()
 * @method static \App\Engine\Domains\ModelQuery<static> startedBy(string $parentId)
 * @method static \App\Engine\Domains\ModelQuery<static> stoppedWith(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> takingNewTasks()
 * @method static \App\Engine\Domains\ModelQuery<static> takingNoNewTasks()
 * @method static \App\Engine\Domains\ModelQuery<static> underSubject(string $subject)
 * @method static \App\Engine\Domains\ModelQuery<static> undismissed()
 * @method static \App\Engine\Domains\ModelQuery<static> withActivity(list<string> $onlineActorIds, list<string> $containerDriverKeys)
 * @method static \App\Engine\Domains\ModelQuery<static> withAncestors(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> withCopy()
 * @method static \App\Engine\Domains\ModelQuery<static> withCopyLag()
 * @method static \App\Engine\Domains\ModelQuery<static> withNativeKey(string $nativeKey)
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> withWork()
 * @method static \App\Engine\Domains\ModelQuery<static> withoutCompactWindow()
 * @method static \App\Engine\Domains\ModelQuery<static> withoutParent()
 * @method static \App\Engine\Domains\ModelQuery<static> withoutWork()
 * @method static \App\Engine\Domains\ModelQuery<static> working()
 * @method static \App\Engine\Domains\ModelQuery<static> workingOn(list<string> $driverKeys)
 * @method static \App\Engine\Domains\ModelQuery<static> workingOrAmong(list<string> $waitingActorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> wroteSince(\Carbon\CarbonInterface $time)
 *
 * @mixin \Eloquent
 */
#[Table('agents')]
#[Searchable('name')]
#[SequenceNumber('number')]
#[SettingSignal(AgentEvent::class)]
#[LeadingActionSignal(AgentEvent::class)]
#[FoundAs(Icon::Agents, 'agents.search.agent')]
#[ReloadSignal(AgentEvent::class, PublicationEvent::class)]
#[Mentionable(['agent', 'subagent'], [
    'number' => ColumnMatch::Number,
    'name' => ColumnMatch::ExactText,
])]
final class Agent extends RootModel implements
    ActionableRecord,
    Actor,
    AddressedRecord,
    ApiRecordProvider,
    ListedRecord,
    ReadableRecord,
    SearchableRecord
{
    use ActsAsActor;
    use AgentRelationApi {
        assignAccount as private __assignAccount;
    }
    use BelongsToOneActor;
    use MatchesNumber;
    use MatchesWords;

    protected const string WORDS_COLUMN = 'name';

    /**
     * The values an agent starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'compact_window' => 0,
        'is_choice_by_hand' => false,
        'is_dismissed' => false,
        'is_kept' => false,
        'takes_new_tasks' => true,
        'starts_agents' => true,
        'answers_child_questions' => true,
        'hears_journal_errors' => false,
        'is_news_untaken' => false,
        'stopped_processes' => '[]',
    ];

    /**
     * Whether the child agent is kept and the room its copy takes are for its own pages alone.
     *
     * @var list<string>
     */
    protected $hidden = ['is_kept', 'copy_bytes', 'last_run_driver'];

    /**
     * @column driver class-string<\App\Engine\Drivers\Contracts\Driver>
     * @column last_run_driver class-string<\App\Engine\Drivers\Contracts\Driver>
     * @column model \App\Engine\Drivers\Contracts\DriverModel
     * @column effort \App\Engine\Drivers\Contracts\DriverEffort
     * @column start_type \App\Engine\Options\ClearableOption<\Domain\Core\Agents\Enums\AgentStartType>
     * @column stopped_processes array<string, string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'driver' => DriverCast::class,
            'last_run_driver' => DriverCast::class,
            'model' => DriverModelCast::class,
            'effort' => DriverEffortCast::class,
            'owner_actor_id' => ClearableOption::class,
            'parent_id' => ClearableOption::class,
            'start_type' => ClearableOption::asCast(AgentStartType::class),
            'origin_subject' => ClearableOption::class,
            'native_key' => ClearableOption::class,
            'branch' => ClearableOption::class,
            'copy_lag' => ClearableOption::asCast(CopyLagData::class),
            'reported_model' => ClearableOption::class,
            'copy_bytes' => ClearableOption::class,
            'role' => ClearableOption::class,
            'used_choice' => ClearableOption::asCast(UsedChoiceData::class),
            'next_choice' => ClearableOption::asCast(UsedChoiceData::class),
            'previous_choice' => ClearableOption::asCast(UsedChoiceData::class),
            'used_compact_window' => ClearableOption::class,
            'stopped_with_actor_id' => ClearableOption::class,
            'stopped_processes' => 'array',
            'is_dismissed' => 'boolean',
            'is_kept' => 'boolean',
            'takes_new_tasks' => 'boolean',
            'starts_agents' => 'boolean',
            'answers_child_questions' => 'boolean',
            'hears_journal_errors' => 'boolean',
            'is_news_untaken' => 'boolean',
        ];
    }

    /**
     * Gives a new agent nobody named a name when it is saved.
     */
    #[Override]
    protected static function booted(): void
    {
        self::creating(self::giveDefaultName(...));
    }

    // ----------[ Constructors ]----------

    /**
     * A new agent on the account, with the next agent number and an actor of its own.
     *
     * @param  Account  $account
     * @param  CreateAgentData  $data
     * @param  Option<string>  $owner  the user it works for; none for an agent no user owns
     * @return self
     */
    public static function create(Account $account, CreateAgentData $data, Option $owner = new None()): self
    {
        $agent = new self();
        $provider = $data->driver::provider();

        $account->assertProvider(new $provider());

        $agent->setAccount($account);

        $agent->fillFromData($data);

        $agent->owner_actor_id = $owner;

        $agent->save();

        $isNative = is_subclass_of($agent->driver, NativeDriver::class);

        $agent->raise(new AgentCreated($agent->id, $agent->actor_id, $agent->number, $agent->name, $isNative));

        return $agent;
    }

    // ----------[ Mutations ]----------

    /**
     * Shares a record with the agent; refused for a record the sharer does not have, and for an id no agent has.
     */
    public static function shareRecordWith(Actor $sharer, RecordReference $record, string $agentActorId): void
    {
        Container::getInstance()->make(RecordOwnerFilter::class)->assertOwned($record, $sharer);

        if (self::query()->forActorId($agentActorId)->option()->isEmpty()) {
            throw AgentRefused::noSuchAgent($agentActorId);
        }

        RecordShare::between($sharer, $record, Audience::ofActor($agentActorId));
    }

    /**
     * Whether the agent still has to get the record; refused for a record the giver does not have, and for an id no
     * agent has.
     *
     * @param  Actor  $giver
     * @param  RecordReference  $record
     * @param  string  $agentActorId
     * @return bool
     */
    public static function awaitsRecord(Actor $giver, RecordReference $record, string $agentActorId): bool
    {
        $container = Container::getInstance();

        $container->make(RecordOwnerFilter::class)->assertOwned($record, $giver);

        if (self::query()->forActorId($agentActorId)->option()->isEmpty()) {
            if ($container->make(ActorResolver::class)->findActor($agentActorId)->isDefined()) {
                throw AgentRefused::noSuchAgent($agentActorId);
            }

            throw TransferRefused::unknownReceiver($agentActorId);
        }

        foreach ($container->make(RecordTypeRegistry::class)->findRecord($record) as $found) {
            if ($found instanceof TransferableRecord && $found->ownerActorId()->isSameAs(new Some($agentActorId))) {
                return false;
            }
        }

        return true;
    }

    /**
     * Takes a record back from the agent; refused for a record the one who takes it does not have.
     */
    public static function endRecordShareWith(Actor $taker, RecordReference $record, string $agentActorId): void
    {
        Container::getInstance()->make(RecordOwnerFilter::class)->assertOwned($record, $taker);

        RecordShare::endBetween($record, Audience::ofActor($agentActorId));
    }

    /**
     * Takes a child agent whose work is over out of the lists.
     *
     * @param  Option<WorkProgress>  $progress
     * @return void
     */
    public function dismiss(Option $progress = new None()): void
    {
        if ($this->is_dismissed) {
            return;
        }

        self::assertWorkIsOver($progress);

        $this->dismissByForce();
    }

    /**
     * Puts a dismissed child agent back in the lists, as it got something new to do.
     */
    public function comeBack(): void
    {
        if (! $this->is_dismissed) {
            return;
        }

        $this->is_dismissed = false;

        $this->save();

        $this->raise(
            new AgentReturned($this->id, $this->actor_id, $this->number, $this->name, $this->parentActorId()),
        );
    }

    /**
     * Takes a child agent out of the lists however far its work is.
     */
    public function dismissByForce(): void
    {
        if ($this->is_dismissed) {
            return;
        }

        $this->is_dismissed = true;

        $this->save();

        $this->raise(
            new AgentDismissed($this->id, $this->actor_id, $this->number, $this->name, $this->parentActorId()),
        );
    }

    /**
     * Makes the new agent the child agent of the parent, once, in the subject and way of starting the link gives.
     */
    public function linkTo(Agent $parent, FamilyLink $link): void
    {
        $this->assertLinkable($parent);

        $this->setParent($parent);

        $this->start_type = $link->type;
        $this->origin_subject = $link->originSubject;
        $this->native_key = $link->nativeKey;

        $this->save();

        $this->raise(new AgentLinked($this->id, $this->actor_id, $this->number, $parent->actor_id, $link->type));
    }

    /**
     * Changes the agent's name and raises the update.
     */
    public function updateWith(UpdateAgentData $data): void
    {
        $this->assertNotNative();

        $this->assertCompactWindowOffered($data);

        $this->fillFromData($data);

        $this->forgetReportedModelOfAnother();

        if (! $this->isDirty()) {
            return;
        }

        $this->save();

        $changed = array_diff(array_keys($this->getChanges()), [$this->getUpdatedAtColumn()]);
        $isShownInChats = array_values($changed) !== ['takes_new_tasks'];

        $this->raise(new AgentUpdated($this->id, $this->actor_id, $this->number, $this->name, $isShownInChats));

        if ($this->wasChanged('takes_new_tasks') && $this->takes_new_tasks) {
            $this->raise(new AgentTakesTasksAgain($this->id, $this->actor_id, $this->number));
        }

        if ($this->wasChanged('compact_window')) {
            $this->announceSizeBelow();
        }
    }

    /**
     * Writes the row before anything is granted to the agent, so of two grants for it only one can commit.
     */
    public function beginGrant(): void
    {
        self::query()->whereKey($this->id)->touch();
    }

    /**
     * Raises that someone asked the agent to stop.
     */
    public function noteStopRequested(): void
    {
        $this->raise(new AgentStopRequested($this->actor_id));
    }

    /**
     * Notes that the agent stopped with another, and which processes of its own ran then.
     */
    public function stopWith(StoppedAlongData $data): void
    {
        $this->stopped_with_actor_id = new Some($data->stopperActorId);
        $this->stopped_processes = $data->processes;

        $this->save();

        $actorIds = [$this->actor_id, $data->stopperActorId];

        $this->raise(new AgentStoppedWithAnother($this->actor_id, $data->stopperActorId, $actorIds));
    }

    /**
     * Drops the note that the agent stopped with another; nothing without one.
     */
    public function forgetStop(): void
    {
        if ($this->stopped_with_actor_id->isEmpty()) {
            return;
        }

        $this->stopped_with_actor_id->clear();

        $this->stopped_processes = [];

        $this->save();
    }

    /**
     * Has the agent that stopped with another go on, naming those of its processes that no longer run.
     */
    public function goOnAfterStop(GoOnAfterStopData $data): void
    {
        $ended = collect($this->stopped_processes)->except($data->runningProcessIds);
        $endedProcessNames = $ended->values()->all();

        $this->forgetStop();

        $this->raise(new AgentGoesOnAfterStop($this->id, $this->actor_id, $endedProcessNames));
    }

    /**
     * Changes what the agent may do, which only a user can; error notices only while the journal is developed.
     */
    public function switchAbilities(Actor $actor, AppEnvironment $environment, SwitchAgentAbilitiesData $data): void
    {
        self::assertUser($actor);

        $this->assertNotNative();

        if ($data->hearsJournalErrors === true) {
            self::assertDevelopment($environment);
        }

        $this->fillFromData($data);

        if (! $this->isDirty()) {
            return;
        }

        $this->save();

        $this->raise(new AgentAbilitiesSwitched(
            $this->id,
            $this->actor_id,
            $this->number,
            $this->name,
            $this->starts_agents,
            $this->answers_child_questions,
            $this->hears_journal_errors,
        ));
    }

    /**
     * Goes on with another account and its driver from the next turn on. The session on the old driver is kept, so the
     * agent can go back to it. A program that stays open between turns keeps its login, so for that one the account is
     * only kept until it starts again.
     */
    public function switchTo(Account $account, SwitchAgentAccountData $data): void
    {
        $this->assertNotNative();

        // Read before the account changes, as an agent that stays on its account keeps its driver.
        $driver = $this->driverOn($account, $data);

        $this->is_choice_by_hand = $this->is_choice_by_hand || ! ($data->isHandover || $data->isAutomatic);

        if ($this->needsNewStartFor($account, $data)) {
            $model = $account->provider->modelOf($data->model)->key();
            $effort = $account->provider->effortOf($data->effort)->key();
            $choice = new UsedChoiceData($account->id, $account->provider->key(), $model, $effort);

            $this->next_choice = new Some($choice);

            if (! $this->saveChoice()) {
                return;
            }

            $this->raise(new AgentAccountChosen($this->id, $this->actor_id, $this->number, $this->name));

            return;
        }

        $isUndone = $this->next_choice->isDefined();

        $this->next_choice->clear();
        $this->previous_choice->clear();

        $this->setAccount($account);

        $this->driver = $driver;
        $this->model = $account->provider->modelOf($data->model);
        $this->effort = $account->provider->effortOf($data->effort);

        $this->forgetReportedModelOfAnother();

        if (! $this->saveChoice()) {
            return;
        }

        $this->raise(new AgentSwitched($this->id, $this->actor_id, $this->number, $this->name));

        if ($isUndone) {
            $this->raise(new AgentAccountChosen($this->id, $this->actor_id, $this->number, $this->name));
        }
    }

    /**
     * Goes on with the account that was chosen while its program was open, and keeps the one it had until a turn ran.
     */
    public function takeChosenAccount(): void
    {
        foreach ($this->next_choice as $choice) {
            $previous = UsedChoiceData::ofAgent($this->asResource());

            $this->next_choice->clear();

            $this->goOnWith($choice);

            $this->previous_choice = new Some($previous);

            $this->save();

            $this->raise(new AgentSwitched($this->id, $this->actor_id, $this->number, $this->name));
        }
    }

    /**
     * Goes back to the account it had before the chosen one, while no turn ran on that yet.
     */
    public function returnToAccount(): void
    {
        foreach ($this->previous_choice as $choice) {
            $this->previous_choice->clear();

            $this->goOnWith($choice);

            $this->save();

            $this->raise(new AgentSwitched($this->id, $this->actor_id, $this->number, $this->name));
        }
    }

    /**
     * Stays on the account it works on, as that answered, and forgets the one before it.
     */
    public function confirmAccount(): void
    {
        $this->previous_choice->clear();

        $this->save();
    }

    /**
     * Keeps after how many tokens its driver compacts, and makes that its own when a user chose it in the driver.
     *
     * @param  int  $window  0 when the driver chooses it itself
     * @param  bool  $isChosen
     */
    public function takeCompactWindow(int $window, bool $isChosen): void
    {
        $this->used_compact_window = new Some($window);

        if ($isChosen) {
            $this->compact_window = $window;
        }

        if (! $this->isDirty()) {
            return;
        }

        $this->save();

        $this->raise(new AgentCompactWindowTaken($this->id, $this->actor_id, $this->number, $this->name));

        // What a driver reports counts for the agents below only while nobody chose a size.
        if ($this->wasChanged('compact_window') || $this->compact_window === 0) {
            $this->announceSizeBelow();
        }
    }

    /**
     * Keeps what the turn in the inbox runs on, and raises it when the turn before it ran on something else. A native
     * agent has these as its own settings from then on.
     *
     * @param  UsedChoiceData  $choice
     * @param  string  $inboxId
     * @param  Option<string>  $firstMessageId  the first message the turn is about; none for one about something else
     */
    public function takeChoice(UsedChoiceData $choice, string $inboxId, Option $firstMessageId = new None()): void
    {
        $previous = $this->used_choice;

        if ($previous->filter($choice->isSameAs(...))->isDefined()) {
            return;
        }

        $this->used_choice = new Some($choice);

        if ($this->isNative()) {
            foreach ($this->presentAccount() as $account) {
                $models = $account->provider->models();

                $this->model = $models->modelOf($choice->model);
                $this->effort = $models->effortOf($choice->effort);
            }

            if ($this->isDirty(['model', 'effort'])) {
                $this->raise(new NativeAgentSettingsTaken($this->id, $this->actor_id, $this->number, $this->name));
            }

            $this->forgetReportedModelOfAnother();
        }

        $this->save();

        foreach ($previous as $replaced) {
            $this->raise(new AgentChoiceTaken(
                $this->id,
                $this->actor_id,
                $this->number,
                $this->name,
                $inboxId,
                $replaced,
                $choice,
                $firstMessageId,
            ));
        }
    }

    /**
     * Says that a turn of the agent goes on with another model or account; what the agent is set to stays.
     */
    public function moveBusyTurn(MoveBusyTurnData $data): void
    {
        $this->raise(new BusyTurnMoved(
            $this->id,
            $this->actor_id,
            $data->inboxId,
            $data->busy,
            $data->next,
            $data->firstMessageId,
        ));
    }

    /**
     * Keeps the Git branch the agent works on now, and raises it when it is another one.
     */
    public function moveToBranch(string $branch): void
    {
        if ($this->isOnBranch($branch)) {
            return;
        }

        $this->branch = new Some($branch);

        $this->save();

        $this->raise(new AgentBranchChanged($this->id, $this->actor_id, $this->number, $branch));
    }

    /**
     * Shows the agent as taking none of its news.
     */
    public function leaveNewsUntaken(): void
    {
        if (! $this->is_news_untaken) {
            $this->is_news_untaken = true;

            $this->save();
        }
    }

    /**
     * Shows the agent as taking its news.
     */
    public function takeNews(): void
    {
        if ($this->is_news_untaken) {
            $this->is_news_untaken = false;

            $this->save();
        }
    }

    /**
     * Keeps the model its driver says it works on, and raises it when that is another one than before.
     */
    public function runOnReportedModel(string $model): void
    {
        if ($this->reported_model->isSameAs(new Some($model))) {
            return;
        }

        $this->reported_model = new Some($model);

        $this->save();

        $this->raise(new AgentModelReported(
            $this->id,
            $this->actor_id,
            $this->number,
            $model,
            $this->origin_subject->isDefined(),
        ));
    }

    /**
     * Keeps how far the agent's own copy lies behind, and raises it when that changed.
     */
    public function fallBehind(CopyLagData $lag): void
    {
        if ($this->isBehindBy($lag)) {
            return;
        }

        $this->copy_lag = new Some($lag);

        $this->save();

        $this->raise(new AgentCopyLagChanged($this->id, $this->actor_id, $this->number, $lag));
    }

    /**
     * Keeps how many bytes the agent's own copy takes, or that it is gone, and raises it when that changed.
     *
     * @param  Option<int>  $bytes
     */
    public function recordCopySize(Option $bytes = new None()): void
    {
        $this->copy_bytes = $bytes;

        if (! $this->isDirty('copy_bytes')) {
            return;
        }

        $this->save();

        $this->raise(new AgentCopySizeChanged($this->id, $this->actor_id, $this->number, $bytes));
    }

    /**
     * Moves the agent to another account, which its next turn runs on.
     */
    public function assignAccount(Account $account): void
    {
        $this->__assignAccount($account);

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
     * Removes the agent, refusing it while a run keeps it busy unless the delete is forced, and always while it is a
     * native child still running; its actor stays.
     */
    public function deleteWith(DeleteAgentData $data): void
    {
        $this->assertNoNativeRun();
        $this->assertIdleUnlessForced($data);

        $this->remove($data->deletedChatId);
    }

    /**
     * Notifies that all these processes of the agent were stopped at once; nothing when there were none.
     *
     * @param  Actor  $stopper
     * @param  Collection<int, Process>  $processes
     */
    public function notifyProcessesStopped(Actor $stopper, Collection $processes): void
    {
        if ($processes->isEmpty()) {
            return;
        }

        $latest = $processes->sortBy('id')->last();

        $labels = $processes->mapWithKeys(static fn (Process $process): array => [
            $process->id => "{$process->shownName()} ({$process->number->getOrElse($process->id)})",
        ]);

        $event = new AgentProcessesStopped(
            $this->id,
            $this->actor_id,
            $this->number,
            $stopper->actorId(),
            $latest->subject(),
            $labels->all(),
        );

        $this->raise($event);
    }

    /**
     * Removes the agent; its actor stays.
     */
    #[Override]
    public function delete(): bool
    {
        return $this->remove();
    }

    /**
     * Removes the agent and records the chat whose deletion caused it, when there was one.
     *
     * @param  Option<string>  $deletedChatId
     * @return bool
     */
    private function remove(Option $deletedChatId = new None()): bool
    {
        $parentActorId = $this->findParent()->map(static fn (Agent $parent): string => $parent->actor_id);
        $childActorIds = $this->children()->getQuery()->textsOf('actor_id');

        $deleted = (bool) parent::delete();

        $this->raise(new AgentDeleted(
            $this->id,
            $this->actor_id,
            $this->number,
            $childActorIds,
            $parentActorId,
            $this->origin_subject,
            $deletedChatId,
        ));

        return $deleted;
    }

    /**
     * The driver of its newest run; none before its first. A list that shows it selects it with its rows.
     *
     * @return Option<class-string<Driver>>
     */
    public function lastRunDriver(): Option
    {
        if (! array_key_exists('last_run_driver', $this->attributes)) {
            $newest = $this->runs()->orderByDesc('created_at')->orderByDesc('id')->first();

            return Option::fromValue($newest)->map(static fn (DriverRun $run): string => $run->driver);
        }

        return Option::fromValue($this->attributes['last_run_driver'])
            ->map(fn (): string => $this->last_run_driver);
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
     * The runs of the agent's actor whose turn was cut short and whose work no other run took up.
     *
     * @return HasMany<DriverRun, $this>
     */
    public function cutShortRuns(): HasMany
    {
        return $this->hasMany(DriverRun::class, 'actor_id', 'actor_id')->cutShort();
    }

    /**
     * The runs of the agent's actor.
     *
     * @return HasMany<DriverRun, $this>
     */
    public function runs(): HasMany
    {
        return $this->hasMany(DriverRun::class, 'actor_id', 'actor_id');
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
        return new PageAccountRelation(Account::query(), $this, 'account_id', 'id', 'account');
    }

    /**
     * The work the agent handed its child agents for one request.
     *
     * @param  string  $requestDigest
     * @return HasMany<AgentAssignment, $this>
     */
    public function assignmentsForRequest(string $requestDigest): HasMany
    {
        return $this->hasMany(AgentAssignment::class, 'parent_id')->forRequest($requestDigest);
    }

    /**
     * The work the agent was given as a child agent.
     *
     * @return HasOne<AgentAssignment, $this>
     */
    public function assignment(): HasOne
    {
        return $this->hasOne(AgentAssignment::class, 'child_actor_id', 'actor_id');
    }

    /**
     * Every child agent of the agent.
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
     * Whether the agent's own copy lies behind as the lag says, as its driver last reported it.
     */
    public function isBehindBy(CopyLagData $lag): bool
    {
        return $this->copy_lag->filter($lag->isSameLagAs(...))->isDefined();
    }

    /**
     * Whether the agent works on the Git branch, as its driver last reported it.
     */
    public function isOnBranch(string $branch): bool
    {
        return $this->branch->isSameAs(Option::fromValue($branch));
    }

    /**
     * The account the agent runs on; none while its account was deleted and no other took its place.
     *
     * @return Option<Account>
     */
    public function presentAccount(): Option
    {
        return Option::fromValue($this->account);
    }

    /**
     * Whether the agent works on its owner's own machine: with the login there, or on a driver that runs there with an
     * account the journal holds.
     */
    public function isLocal(): bool
    {
        return $this->presentAccount()->filter(static fn (Account $account): bool => $account->isLocal())->isDefined()
            || Reflector::matchesType($this->driver, RelayDriver::class);
    }

    /**
     * Whether the agent works in its container: on a driver that runs there, and on no local account, whose agents run
     * on the user's machine. A child agent that runs in the driver of another works where that one does.
     */
    public function worksInAgentContainer(): bool
    {
        if ($this->isNative()) {
            return $this->parent?->worksInAgentContainer() ?? false;
        }

        return $this->driver::worksInAgentContainer() && ! $this->isLocal();
    }

    /**
     * Whether the agent's own driver started it, so the journal only observes it.
     */
    public function isNative(): bool
    {
        return $this->start_type->filter(self::isNativeType(...))->isDefined();
    }

    /**
     * Whether the agent was given work, for one read with how it stands.
     *
     * @return bool
     *
     * @throws RelationNotSelected for an agent read without how it stands
     */
    public function hasAssignment(): bool
    {
        $this->assertReadWithStanding();

        return (bool) $this->getAttribute('has_assignment');
    }

    // ----------[ Getters ]----------

    /**
     * The agent facts that determine whether it can take a goal.
     */
    public function goalCandidate(): GoalCandidate
    {
        return new GoalCandidate($this->id, $this->actor_id, $this->account_id, $this->parent_id, $this->isNative());
    }

    /**
     * The agents above it, the nearest first.
     *
     * @return list<Agent>
     */
    public function ancestors(): array
    {
        if ($this->parent_id->isEmpty()) {
            return [];
        }

        $above = self::query()->above($this->actor_id)->get()->keyBy('id');

        return $this->lineAmong($above);
    }

    /**
     * The agents the journal does not use for itself.
     *
     * @return ModelQuery<static>
     */
    #[Override]
    public static function offeredQuery(): ModelQuery
    {
        return self::query()->listed();
    }

    /**
     * Who an agent made by the actor works for: the actor's own owner when the actor is an agent, else the actor.
     */
    public static function ownerIdFor(Actor $actor): string
    {
        return self::ownerIdOf($actor->actorId())->getOrElse($actor->actorId());
    }

    /**
     * The actor id of the user the agent works for; none for an agent without one, and for an actor that is no agent.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public static function ownerIdOf(string $actorId): Option
    {
        return self::query()->forActorId($actorId)->option()
            ->flatMap(static fn (self $agent): Option => $agent->owner_actor_id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchHit(): SearchHit
    {
        return SearchHit::of($this, 'agents.show', "#{$this->number} {$this->name}");
    }

    /**
     * The assignment the agent already made for the same request; refused when the request now names other work.
     *
     * @param  string  $requestDigest
     * @param  string  $inputDigest
     * @return Option<AgentAssignment>
     */
    public function recallAssignment(string $requestDigest, string $inputDigest): Option
    {
        return $this->firstAssignmentsForRequest($requestDigest)
            ->map(static fn (AgentAssignment $assignment): AgentAssignment => $assignment->recall($inputDigest));
    }

    /**
     * The model of its account's provider that the report names; its own model when it names none or an unknown one.
     *
     * @param  NativeSubagentData  $report
     * @return DriverModel
     */
    public function modelFor(NativeSubagentData $report): DriverModel
    {
        $account = $this->presentAccount();

        return $report->model
            ->flatMap(static fn (string $model): Option => $account
                ->flatMap(static fn (Account $held): Option => $held->provider->findModel($model)))
            ->getOrElse($this->model);
    }

    /**
     * The name users see: with what the agent is there for behind it, when it has such a role.
     */
    public function familyLabel(): string
    {
        return $this->role
            ->map(fn (string $role): string => __('agents.model.agent.family_label', [
                'name' => $this->name,
                'role' => $role,
            ]))
            ->getOrElse($this->name);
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
     * @param  WorkingFolder  $folder
     * @param  string  $inboxId
     * @param  int  $contextSize  after how many tokens its context is compacted; 0 leaves it to the driver
     * @return SessionSettings
     */
    public function sessionSettingsFor(WorkingFolder $folder, string $inboxId, int $contextSize): SessionSettings
    {
        return new SessionSettings(
            $this->driver,
            $this->account_id,
            $this->model,
            $this->effort,
            $folder->path,
            $inboxId,
            $folder->mounts,
            $folder->hasDriverTools,
            $folder->key,
            $contextSize,
        );
    }

    /**
     * The agent's actions, the same in its list item's menu and on its reader.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return AgentActionsData::from($this);
    }

    /**
     * The native occurrence after accepting a later report, or none for a report that changed nothing.
     *
     * @param  DriverRun  $run
     * @param  OccurrenceChange  $data
     * @return Option<NativeOccurrence>
     */
    public function recordNativeReport(DriverRun $run, OccurrenceChange $data): Option
    {
        $occurrence = $this->getNativeOccurrence();
        $accepted = $occurrence->recordReport($this, $run, $data);

        return Option::when($accepted, $occurrence);
    }

    /**
     * Marks the native child interrupted, as its host's run ended first.
     */
    public function interruptNativeOccurrence(): NativeOccurrence
    {
        $occurrence = $this->getNativeOccurrence();

        $occurrence->interrupt($this);

        return $occurrence;
    }

    /**
     * {@inheritDoc}
     *
     * What an agent of the list needs, such as its account or the agent that started it, is read once for all of them.
     *
     * @param  array<array-key, self>  $models
     * @return Collection<array-key, self>
     */
    #[Override]
    public function newCollection(array $models = []): Collection
    {
        return new Collection($models)->withRelationshipAutoloading();
    }

    /**
     * The agent's pending processes for the actor that stops them: first those in the line, then those that run.
     *
     * Refuses any but the agent itself and the agents above it.
     *
     * @param  Actor  $stopper
     * @return Collection<int, Process>
     */
    public function pendingProcessesFor(Actor $stopper): Collection
    {
        $this->assertStoppableBy($stopper);

        return $this->pendingProcesses();
    }

    /**
     * Its background processes that run or wait in the line, those that wait first.
     *
     * @return Collection<int, Process>
     */
    public function pendingProcesses(): Collection
    {
        return Process::query()->pendingWithRunsOf($this->actor_id)->get();
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses what only a journal in development offers.
     */
    private static function assertDevelopment(AppEnvironment $environment): void
    {
        if (! $environment->isDevelopment()) {
            throw AgentRefused::journalErrorsOutsideDevelopment();
        }
    }

    /**
     * Refuses an agent read without how it stands.
     */
    private function assertReadWithStanding(): void
    {
        if (! $this->hasAttribute('has_assignment')) {
            throw RelationNotSelected::named('has_assignment');
        }
    }

    /**
     * Refuses to compact at a newly chosen size that its driver does not offer for the model it then has.
     */
    private function assertCompactWindowOffered(UpdateAgentData $data): void
    {
        $provider = $this->provider();
        $model = $data->chosenModel()->map($provider->models()->modelOf(...))->getOrElse($this->model);

        foreach ($data->chosenCompactWindow() as $window) {
            $offered = [$this->compact_window, ...$provider->models()->compactWindows($model)];
            $isOffered = in_array($window, $offered, true);

            if (! $isOffered) {
                throw DriverSettingRefused::compactWindowUnavailable($provider->label(), $model->label());
            }
        }
    }

    /**
     * Refuses the stop of its processes by any but the agent itself and the agents above it.
     */
    private function assertStoppableBy(Actor $actor): void
    {
        if ($this->actor_id !== $actor->actorId() && ! $this->isBelow($actor)) {
            throw AgentRefused::stopOfProcesses($this->name);
        }
    }

    /**
     * Refuses a clean-up by any but a user and the agents above it.
     */
    public function assertCleanableBy(Actor $actor): void
    {
        if (! new UserActorType()->includes($actor) && ! $this->isBelow($actor)) {
            throw AgentRefused::cleanUpFromOutside($this->name);
        }
    }

    /**
     * Refuses a clean-up by force by any but a user, as work can be lost with it.
     */
    public function assertForcedBy(Actor $actor): void
    {
        if (! new UserActorType()->includes($actor)) {
            throw AgentRefused::forceByAgent();
        }
    }

    /**
     * Refuses a delete that is not forced while a run keeps the agent busy.
     */
    private function assertIdleUnlessForced(DeleteAgentData $data): void
    {
        if ($data->isForced) {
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
     * Refuses a change of what an agent may do by anyone but a user.
     */
    private static function assertUser(Actor $actor): void
    {
        if (! new UserActorType()->includes($actor)) {
            throw AgentRefused::switchByAgent();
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
     * Refuses to take a child agent out of the lists whose work is not over.
     *
     * @param  Option<WorkProgress>  $progress
     */
    private static function assertWorkIsOver(Option $progress = new None()): void
    {
        if ($progress->filter(static fn (WorkProgress $value): bool => $value->status->isOver())->isEmpty()) {
            throw AgentRefused::cannotDismiss();
        }
    }

    /**
     * Refuses a parent the agent cannot have: itself, or a second one.
     */
    private function assertLinkable(Agent $parent): void
    {
        if ($this->start_type->isDefined() || $this->is($parent)) {
            throw AgentRefused::invalidParent();
        }
    }

    // ----------[ Internals ]----------

    /**
     * The agents above it that the collection holds, the nearest first.
     *
     * @param  Collection<array-key, Agent>  $above  keyed by id
     * @return list<Agent>
     */
    private function lineAmong(Collection $above): array
    {
        foreach ($this->parent_id as $parentId) {
            foreach (Option::fromValue($above->get($parentId)) as $parent) {
                return [$parent, ...$parent->lineAmong($above)];
            }
        }

        return [];
    }

    /**
     * Raises the update of each agent below that has no size of its own, as the size it compacts at is now another.
     */
    private function announceSizeBelow(): void
    {
        $followers = self::query()->below($this->actor_id)->undismissed()->withoutCompactWindow()->get();

        foreach ($followers as $follower) {
            $follower->raise(
                new AgentInheritedSizeChanged($follower->id, $follower->actor_id, $follower->number, $follower->name),
            );
        }
    }

    /**
     * The actor of the agent that started this one; none for an agent a user started.
     *
     * @return Option<string>
     */
    private function parentActorId(): Option
    {
        return $this->findParent()->map(static fn (Agent $parent): string => $parent->actor_id);
    }

    /**
     * Who is notified that it did not come back: the agent above it, or its user when no agent is.
     *
     * @return list<string>
     */
    public function tellsOfDropOut(): array
    {
        return $this->parentActorId()->orElse($this->owner_actor_id)
            ->map(static fn (string $actorId): array => [$actorId])
            ->getOrElse([]);
    }

    /**
     * Whether the actor is an agent above this one: the one that started it, the one that started that, and so on.
     */
    private function isBelow(Actor $actor): bool
    {
        return self::query()->above($this->actor_id)->forActorId($actor->actorId())->exists();
    }

    /**
     * Names a new agent that was given no name after its number, once the number is filled.
     */
    private static function giveDefaultName(self $agent): void
    {
        if ($agent->hasAttribute('name')) {
            return;
        }

        $agent->name = app(AgentNameChooser::class)->choose();
    }

    /**
     * Saves what the agent goes on with, and gives whether that is another choice. That a user picked it by hand is kept
     * too, and changes nothing of what the agent runs on.
     */
    private function saveChoice(): bool
    {
        $isOther = Arr::except($this->getDirty(), ['is_choice_by_hand']) !== [];

        $this->save();

        return $isOther;
    }

    /**
     * Whether only a new start of the agent's program brings it on the account: it is another one, and the program stays
     * open between turns and runs.
     */
    private function needsNewStartFor(Account $account, SwitchAgentAccountData $data): bool
    {
        return ! $data->isHandover
            && $account->id !== $this->account_id
            && $this->hasSessionOpen();
    }

    /**
     * Whether a program runs that keeps the login it started with. One of an agent whose terminal is closed takes the
     * login anew for each turn.
     */
    private function hasSessionOpen(): bool
    {
        return $this->openRuns()->pluck('driver')->contains(
            static fn (string $driver): bool => $driver::lifetime()->is(RunLifetime::Session),
        );
    }

    /**
     * Puts the agent on the account, the model and the effort of the choice, with the driver its own keeps there.
     */
    private function goOnWith(UsedChoiceData $choice): void
    {
        $account = Account::query()->findOrFail($choice->accountId);
        $data = SwitchAgentAccountData::new($choice->model, $choice->effort);
        $driver = $this->driverOn($account, $data);

        $this->setAccount($account);

        $this->driver = $driver;
        $this->model = $account->provider->modelOf($choice->model);
        $this->effort = $account->provider->effortOf($choice->effort);

        $this->forgetReportedModelOfAnother();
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

        if ($account->id === $this->account_id) {
            return $this->driver;
        }

        return $this->driver::driverOn($account->asResource())
            ->getOrThrow(AgentRefused::accountUnusable($this->name, $account->label));
    }

    /**
     * Whether the type is that of a child agent its parent's own driver started.
     */
    private static function isNativeType(AgentStartType $type): bool
    {
        return $type->is(AgentStartType::Native);
    }

    /**
     * Forgets the reported model once the agent is given a model that one is no version of.
     */
    private function forgetReportedModelOfAnother(): void
    {
        if (! $this->isDirty(['driver', 'model'])) {
            return;
        }

        $isOfModel = $this->reported_model
            ->flatMap($this->provider()->models()->reportedAs(...))
            ->filter(fn (DriverModel $model): bool => $model->key() === $this->model->key());

        if ($isOfModel->isEmpty()) {
            $this->reported_model->clear();
        }
    }

    /**
     * The provider whose driver the agent's driver runs.
     */
    private function provider(): AccountProvider
    {
        $provider = $this->driver::provider();

        return new $provider();
    }

    /**
     * Limits the occurrences to those still running.
     *
     * @param  Builder<NativeOccurrence>  $occurrences
     * @return Builder<NativeOccurrence>
     */
    private static function stillRunning(Builder $occurrences): Builder
    {
        return $occurrences->running();
    }

    /**
     * Keeps the receipts of work without a report.
     *
     * @param  Builder<AgentAssignment>  $work
     * @return Builder<AgentAssignment>
     */
    private static function unreported(Builder $work): Builder
    {
        return $work->withoutReport();
    }

    /**
     * Keeps the receipts of work in which the child asks for an answer.
     *
     * @param  Builder<AgentAssignment>  $work
     * @return Builder<AgentAssignment>
     */
    private static function asking(Builder $work): Builder
    {
        return $work->askingForAnswer();
    }

    /**
     * Keeps the runs that are in a turn.
     *
     * @param  Builder<DriverRun>  $runs
     * @return Builder<DriverRun>
     */
    private static function inTurn(Builder $runs): Builder
    {
        return $runs->working();
    }

    /**
     * Limits the accounts of agents to the logins the journal holds.
     *
     * @param  Builder<Account>  $accounts
     * @return Builder<Account>
     */
    private static function onHeldAccount(Builder $accounts): Builder
    {
        return $accounts->held();
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the agents that are told of errors of the journal, which are those not switched off from it.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function hearingJournalErrors(Builder $query): void
    {
        $query->where('hears_journal_errors', true);
    }

    /**
     * Limits the agents to those that run or wait, or still owe the report of their work.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $waitingActorIds
     */
    #[Scope]
    protected function workingOrAmong(Builder $query, array $waitingActorIds): void
    {
        $query
            ->whereHas('nativeOccurrence', self::stillRunning(...))
            ->orWhereHas('openRuns')
            ->orWhereHas('cutShortRuns')
            ->orWhereIn('actor_id', $waitingActorIds)
            ->orWhereHas('assignment', static fn (Builder $work): Builder => $work->withoutReport());
    }

    /**
     * Keeps the agents with exactly this name.
     *
     * @param  Builder<self>  $query
     * @param  string  $name
     */
    #[Scope]
    protected function named(Builder $query, string $name): void
    {
        // The first word is what the index of the names holds.
        $query->whereRaw('first_word(name) = first_word(?)', [$name])->where('name', $name);
    }

    /**
     * Limits the query to the child agents started in the subject.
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
     * Limits the query to the child agents started in the subject, with those they started themselves.
     *
     * @param  Builder<self>  $query
     * @param  string  $subject
     */
    #[Scope]
    protected function underSubject(Builder $query, string $subject): void
    {
        $query->whereRaw(<<<'SQL'
            agents.id = any(array(
                with recursive family (id) as (
                    select id from agents where origin_subject = ?
                    union
                    select agents.id from agents join family on agents.parent_id = family.id
                )
                select id from family
            ))
            SQL, [$subject]);
    }

    /**
     * Limits the query to the child agents whose work may go on: a native child still running, or a journal child agent
     * with an open run, without a report, or that waits. Every other one is over.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $waitingActorIds
     */
    #[Scope]
    protected function possiblyAtWork(Builder $query, array $waitingActorIds): void
    {
        $query->where(static fn (Builder $agents): Builder => $agents->workingOrAmong($waitingActorIds));
    }

    /**
     * Limits the query to the agents that can still work: those still listed that were given no work, or whose work may
     * go on.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ableToWork(Builder $query): void
    {
        $query->undismissed()->where(self::freeOrBusy(...));
    }

    /**
     * Limits the query to the agents that can work no more.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function spent(Builder $query): void
    {
        $query->whereNot(static fn (Builder $agents): Builder => $agents->ableToWork());
    }

    /**
     * Limits the query to the agents nobody chose a size to compact at for.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withoutCompactWindow(Builder $query): void
    {
        $query->where('compact_window', 0);
    }

    /**
     * Leaves out the agents the journal uses for itself, which stand in no list, picker or total.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function listed(Builder $query): void
    {
        Container::getInstance()->make(InternalAgentReader::class)->excludeFrom($query);
    }

    /**
     * Limits the query to agents that still appear in the lists.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function undismissed(Builder $query): void
    {
        $query->where('is_dismissed', false);
    }

    /**
     * Limits the query to the agents that take new tasks.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function takingNewTasks(Builder $query): void
    {
        $query->where('takes_new_tasks', true);
    }

    /**
     * Limits the query to the agents that take no new tasks.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function takingNoNewTasks(Builder $query): void
    {
        $query->where('takes_new_tasks', false);
    }

    /**
     * Limits the query to agents that still appear in the lists, or that their agent keeps.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function retained(Builder $query): void
    {
        $query->where(
            static fn (Builder $agents): Builder => $agents->where('is_dismissed', false)->orWhere('is_kept', true),
        );
    }

    /**
     * Limits the query to the agents with a copy of a project that was measured.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withCopy(Builder $query): void
    {
        $query->whereNotNull('copy_bytes');
    }

    /**
     * Sorts the agents by the room their copy takes, the largest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function largestCopyFirst(Builder $query): void
    {
        $query->orderByDesc('copy_bytes')->orderBy('id');
    }

    /**
     * Limits the query to the child agents a driver started itself.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function native(Builder $query): void
    {
        $query->where('start_type', AgentStartType::Native);
    }

    /**
     * Limits the query to the native child its driver reports by the key, which no other child has.
     *
     * @param  Builder<self>  $query
     * @param  string  $nativeKey
     */
    #[Scope]
    protected function withNativeKey(Builder $query, string $nativeKey): void
    {
        $query->where('native_key', $nativeKey);
    }

    /**
     * Limits the query to the native children still running in one of the runs.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $runIds
     */
    #[Scope]
    protected function runningInRuns(Builder $query, array $runIds): void
    {
        $query->whereHas(
            'nativeOccurrence',
            static fn (Builder $occurrences): Builder => $occurrences->runningIn($runIds),
        );
    }

    /**
     * Limits the query to the agents on one of the drivers, with the child agents those drivers started themselves,
     * which work where the driver does.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $driverKeys
     */
    #[Scope]
    protected function workingOn(Builder $query, array $driverKeys): void
    {
        $marks = implode(', ', array_fill(0, count($driverKeys), '?'));

        $query->whereRaw(<<<SQL
            agents.id = any(array(
                with recursive placed (id) as (
                    select id from agents where driver in ({$marks})
                    union
                    select agents.id from agents join placed on agents.parent_id = placed.id
                    where agents.start_type = ?
                )
                select id from placed
            ))
            SQL, [...$driverKeys, AgentStartType::Native->value]);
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
     * Limits the query to the agents given their work in the inbox.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     */
    #[Scope]
    protected function givenWorkIn(Builder $query, string $inboxId): void
    {
        $query->whereIn('id', AgentAssignment::query()->forInbox($inboxId)->childIds());
    }

    /**
     * Limits the query to the agents the user owns, without those their agents started.
     *
     * @param  Builder<self>  $query
     * @param  string  $ownerActorId
     */
    #[Scope]
    protected function ownedBy(Builder $query, string $ownerActorId): void
    {
        $query->where('owner_actor_id', $ownerActorId);
    }

    /**
     * Limits the query to the agents that run on a driver of the account and may use it by their owner. One without an
     * owner is given too, as the agent that started it says who it works for.
     *
     * @param  Builder<self>  $query
     * @param  Account  $account
     */
    #[Scope]
    protected function mayFitAccount(Builder $query, Account $account): void
    {
        $query->whereIn('driver', $account->driverKeys());

        foreach ($account->limitedToOwnerIds() as $ownerIds) {
            $query->where(static fn (Builder $agents): Builder => $agents
                ->whereIn('owner_actor_id', $ownerIds)
                ->orWhereNull('owner_actor_id'));
        }
    }

    /**
     * Limits the query to the agents no other agent started; one whose parent was deleted stays a child agent.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function main(Builder $query): void
    {
        $query->whereNull('start_type');
    }

    /**
     * Limits the query to the agents whose name holds the words, and to those that are one of the actors.
     *
     * @param  Builder<self>  $query
     * @param  string  $words
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function namedOrActingAs(Builder $query, string $words, array $actorIds): void
    {
        $query->where(static fn (Builder $either): Builder => $either
            ->containingWords($words)
            ->orWhereIn('actor_id', $actorIds));
    }

    /**
     * Limits the query to the agents with no agent above them: the main agents, and the child agents whose parent was
     * deleted.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withoutParent(Builder $query): void
    {
        $query->whereNull('parent_id');
    }

    /**
     * Limits the query to the agents another agent started.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function started(Builder $query): void
    {
        $query->whereNotNull('parent_id');
    }

    /**
     * Limits the query to the agents the agent started itself.
     *
     * @param  Builder<self>  $query
     * @param  string  $parentId
     */
    #[Scope]
    protected function startedBy(Builder $query, string $parentId): void
    {
        $query->where('parent_id', $parentId);
    }

    /**
     * Limits the query to the child agents the actor gave work itself.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function givenWorkBy(Builder $query, string $actorId): void
    {
        $query->whereHas(
            'assignment',
            static fn (Builder $work): Builder => $work->where('parent_actor_id', $actorId),
        );
    }

    /**
     * Limits the query to agents whose copy of the project misses commits.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withCopyLag(Builder $query): void
    {
        $query->whereNotNull('copy_lag');
    }

    /**
     * Limits the query to the child agents the journal gave work, so to none of a program itself.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withWork(Builder $query): void
    {
        $query->whereHas('assignment');
    }

    /**
     * Limits the query to the agents no other agent gave work.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withoutWork(Builder $query): void
    {
        $query->whereDoesntHave('assignment');
    }

    /**
     * Limits the query to the child agents that wrote about their work after the time.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $time
     */
    #[Scope]
    protected function wroteSince(Builder $query, CarbonInterface $time): void
    {
        $query->whereHas('assignment', static fn (Builder $work): Builder => $work->repliedSince($time));
    }

    /**
     * Limits the query to the agents above that of the actor: the one that started it, the one that started that, and so
     * on.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function above(Builder $query, string $actorId): void
    {
        $query->whereRaw(<<<'SQL'
            agents.id = any(array(
                with recursive family (parent_id) as (
                    select parent_id from agents where actor_id = ?
                    union
                    select agents.parent_id from agents join family on agents.id = family.parent_id
                )
                select parent_id from family where parent_id is not null
            ))
            SQL, [$actorId]);
    }

    /**
     * Limits the query to those that stopped with the actor and have not gone on.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function stoppedWith(Builder $query, string $actorId): void
    {
        $query->where('stopped_with_actor_id', $actorId);
    }

    /**
     * Keeps the agents that dropped out in the middle of work and have not come back.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function droppedOut(Builder $query): void
    {
        $query->whereIn('actor_id', AgentRestart::query()->select('actor_id'));
    }

    /**
     * Limits the query to the actor and those above it.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function lineOf(Builder $query, string $actorId): void
    {
        $query->whereRaw(<<<'SQL'
            agents.id = any(array(
                with recursive line (id, parent_id) as (
                    select id, parent_id from agents where actor_id = ?
                    union
                    select agents.id, agents.parent_id from agents join line on agents.id = line.parent_id
                )
                select id from line
            ))
            SQL, [$actorId]);
    }

    /**
     * Limits the query to those whose agent program started the actor inside itself: the one that did, the one that
     * started that one the same way, and so on.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function nativeGiversOf(Builder $query, string $actorId): void
    {
        $query->whereRaw(<<<'SQL'
            agents.id = any(array(
                with recursive givers (parent_id) as (
                    select parent_id from agents where actor_id = ? and start_type = ?
                    union
                    select agents.parent_id from agents join givers on agents.id = givers.parent_id
                    where agents.start_type = ?
                )
                select parent_id from givers where parent_id is not null
            ))
            SQL, [$actorId, AgentStartType::Native->value, AgentStartType::Native->value]);
    }

    /**
     * Limits the query to the child agents of the actor, with those they started themselves.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function below(Builder $query, string $actorId): void
    {
        $query->whereRaw(<<<'SQL'
            agents.id = any(array(
                with recursive family (id) as (
                    select children.id from agents as children
                    join agents as parents on children.parent_id = parents.id
                    where parents.actor_id = ?
                    union
                    select agents.id from agents join family on agents.parent_id = family.id
                )
                select id from family
            ))
            SQL, [$actorId]);
    }

    /**
     * Keeps the named actors and their ancestors.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function withAncestors(Builder $query, array $actorIds): void
    {
        $query->whereRaw(<<<'SQL'
            agents.id = any(array(
                with recursive family (id, parent_id) as (
                    select id, parent_id from agents
                    where actor_id = any(cast(string_to_array(?, ',') as bpchar[]))
                    union
                    select agents.id, agents.parent_id from agents join family on agents.id = family.parent_id
                )
                select id from family
            ))
            SQL, [implode(',', $actorIds)]);
    }

    /**
     * Limits the query to the agent that started that of the actor.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function parentOf(Builder $query, string $actorId): void
    {
        $query->whereHas('children', static fn (Builder $children): Builder => $children->where('actor_id', $actorId));
    }

    /**
     * Limits the query to the agents that work on the account.
     *
     * @param  Builder<self>  $query
     * @param  string  $accountId
     */
    #[Scope]
    protected function onAccount(Builder $query, string $accountId): void
    {
        $query->where('account_id', $accountId);
    }

    /**
     * Limits the query to the agents that work on one of the accounts.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $accountIds
     */
    #[Scope]
    protected function onAccounts(Builder $query, array $accountIds): void
    {
        $query->whereIn('account_id', $accountIds);
    }

    /**
     * Limits the query to the agents with a turn running now.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function working(Builder $query): void
    {
        $query->whereHas('openRuns', static fn (Builder $runs): Builder => $runs->working());
    }

    /**
     * Limits the query to the agents at work: in a turn, running natively, owing a report, asking for an answer, or one
     * of those named.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $waitingActorIds
     */
    #[Scope]
    protected function busyOrAmong(Builder $query, array $waitingActorIds): void
    {
        $query->where(static fn (Builder $agents): Builder => $agents
            ->whereHas('openRuns', self::inTurn(...))
            ->orWhereHas('nativeOccurrence', self::stillRunning(...))
            ->orWhereHas('assignment', self::unreported(...))
            ->orWhereHas('assignment', self::asking(...))
            ->orWhereIn('actor_id', $waitingActorIds));
    }

    /**
     * Gives the agents with what each does now as their status: at work in a turn, there to work, or away. One that works
     * in its container is there while it is online, any other while a run of it is open.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $onlineActorIds
     * @param  list<string>  $containerDriverKeys  the drivers whose agents work in a container
     */
    #[Scope]
    protected function withActivity(Builder $query, array $onlineActorIds, array $containerDriverKeys): void
    {
        $states = self::query()->select('agents.id as agent_id')->withExists([
            'openRuns as is_working' => self::inTurn(...),
            'openRuns as is_connected',
            'account as has_held_account' => self::onHeldAccount(...),
        ])->addSelect([
            'last_run_driver' => DriverRun::query()->select('driver')
                ->whereColumn('driver_runs.actor_id', 'agents.actor_id')
                ->orderByDesc('created_at')->orderByDesc('id')->limit(1),
        ]);

        $bindings = [
            MainAgentStatus::Working->value,
            json_encode($containerDriverKeys, JSON_THROW_ON_ERROR),
            json_encode($onlineActorIds, JSON_THROW_ON_ERROR),
            MainAgentStatus::Idle->value,
            MainAgentStatus::Offline->value,
        ];

        $query->joinSub($states, 'states', 'states.agent_id', '=', 'agents.id')
            ->select('agents.*', 'states.last_run_driver')
            ->selectRaw(<<<'SQL'
                case
                    when states.is_working then ?
                    when case
                        when states.has_held_account and agents.driver in (select jsonb_array_elements_text(?::jsonb))
                            then agents.actor_id in (select jsonb_array_elements_text(?::jsonb))
                        else states.is_connected
                    end then ?
                    else ?
                end as status
                SQL, $bindings);
    }

    /**
     * Counts the agents on each account, under the account's id.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function countedByAccount(Builder $query): void
    {
        $query->select('account_id')->selectRaw('count(*) as agent_count')->groupBy('account_id');
    }

    /**
     * Gives the agents with only what a list shows of them: when one of their runs last changed, whether they were given
     * work, and the native child each may be.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forStandings(Builder $query): void
    {
        $hasAssignment = AgentAssignment::query()->existingForAgents();

        $query
            ->select(['id', 'name', 'role', 'driver', 'model', 'effort', 'native_key', 'actor_id'])
            ->selectSub($hasAssignment, 'has_assignment')
            ->withMax('runs', 'updated_at')
            ->with('nativeOccurrence');
    }

    /**
     * Narrows the agents to those without work and those whose work may go on.
     *
     * @param  Builder<self>  $agents
     */
    private static function freeOrBusy(Builder $agents): void
    {
        $agents->where(self::givenNoWork(...))->orWhere(self::stillAtWork(...));
    }

    /**
     * Narrows the agents to those that were given no work.
     *
     * @param  Builder<self>  $free
     */
    private static function givenNoWork(Builder $free): void
    {
        $free->doesntHave('nativeOccurrence')->doesntHave('assignment');
    }

    /**
     * Narrows the agents to those whose work may go on.
     *
     * @param  Builder<self>  $busy
     */
    private static function stillAtWork(Builder $busy): void
    {
        $busy->possiblyAtWork([]);
    }
}
