<?php

declare(strict_types=1);

namespace App\Engine\Shell\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Concerns\SharedWithItsUser;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\AddressedRecord;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\FoundByAny;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Health\Dto\CommandPlace;
use App\Engine\Machine\MachineShares;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Pruning\Attributes\KeepsNewest;
use App\Engine\Pruning\Contracts\Prunable;
use App\Engine\Pruning\Contracts\PrunedByCommand;
use App\Engine\Records\Contracts\NumberedReference;
use App\Engine\Records\Exceptions\RecordMissing;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Attributes\FoundAs;
use App\Engine\Search\Attributes\FoundLast;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Attributes\WrittenBy;
use App\Engine\Search\Contracts\PrivateRecord;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\Dto\SearchTerms;
use App\Engine\Search\SearchHit;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Shell\AddedProcessSubjects;
use App\Engine\Shell\Commands\PruneProcesses\PruneProcessesCommand;
use App\Engine\Shell\Contracts\ProcessAddress;
use App\Engine\Shell\Contracts\ProcessHost;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\CreateJournalProcessData;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Data\ProcessActivityData;
use App\Engine\Shell\Data\StopIdleProcessData;
use App\Engine\Shell\Data\StopProcessData;
use App\Engine\Shell\Data\UpdateProcessData;
use App\Engine\Shell\Data\UsedMemoryData;
use App\Engine\Shell\Dto\ChosenPlace;
use App\Engine\Shell\Dto\CreateProcessData;
use App\Engine\Shell\Dto\ElapsedTime;
use App\Engine\Shell\Dto\ProcessLocation;
use App\Engine\Shell\Dto\ProcessOrigin;
use App\Engine\Shell\Dto\ProcessReadiness;
use App\Engine\Shell\Dto\ProcessReview;
use App\Engine\Shell\Dto\ProcessStop;
use App\Engine\Shell\Enums\LineTurn;
use App\Engine\Shell\Enums\ProcessLane;
use App\Engine\Shell\Enums\ProcessSource;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Events\BackgroundProcessCreated;
use App\Engine\Shell\Events\BackgroundProcessEnded;
use App\Engine\Shell\Events\ProcessCreated;
use App\Engine\Shell\Events\ProcessFilesWanted;
use App\Engine\Shell\Events\ProcessFinished;
use App\Engine\Shell\Events\ProcessKept;
use App\Engine\Shell\Events\ProcessMovedUp;
use App\Engine\Shell\Events\ProcessRanSilently;
use App\Engine\Shell\Events\ProcessReviewRequested;
use App\Engine\Shell\Events\ProcessStarted;
use App\Engine\Shell\Events\ProcessStopFailed;
use App\Engine\Shell\Events\ProcessStopRequested;
use App\Engine\Shell\Events\ProcessTypeUpdated;
use App\Engine\Shell\Events\ProcessWaitChanged;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Jobs\StartProcess;
use App\Engine\Shell\JournalHost;
use App\Engine\Shell\Models\Concerns\Api\ProcessRelationApi;
use App\Engine\Shell\Progress\ProcessProgressReader;
use App\Engine\Shell\Resources\ProcessResource;
use App\Enums\Icon;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Override;

/**
 * One shell command an agent ran in a driver run, or one piece of work of the journal itself: its command line, what it
 * printed and whether it still runs.
 *
 * @property string $id
 * @property string $actor_id
 * @property ClearableOption<string> $run_id
 * @property string $tool_call_id
 * @property string $command
 * @property ClearableOption<string> $output
 * @property ProcessStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $name
 * @property ClearableOption<int> $exit_code
 * @property ClearableOption<string> $working_folder
 * @property ClearableOption<string> $started_at
 * @property int $queue_order
 * @property ClearableOption<string> $native_key
 * @property ClearableOption<string> $asked_at
 * @property ClearableOption<string> $kept_at
 * @property ClearableOption<string> $stop_requested_at
 * @property ClearableOption<string> $stop_failed_at
 * @property ProcessType $type
 * @property ClearableOption<int> $number
 * @property ClearableOption<int> $idle_minutes
 * @property ClearableOption<StopReason> $stop_reason
 * @property ClearableOption<string> $stopper_actor_id
 * @property bool $is_short
 * @property ClearableOption<string> $without_reply_since
 * @property ClearableOption<string> $journal_work
 * @property ClearableOption<string> $work_subject
 * @property bool $is_external
 * @property list<string> $added_subjects
 * @property ClearableOption<string> $turn_id
 * @property ClearableOption<int> $memory_bytes
 * @property bool $is_memory_incomplete
 * @property ClearableOption<int> $memory_megabytes
 * @property ClearableOption<string> $repeat_key
 * @property ProcessSource $source
 * @property ClearableOption<string> $execution_host
 * @property ClearableOption<string> $looked_at
 * @property bool $is_end_quoted
 * @property ClearableOption<string> $waiting_since
 * @property ClearableOption<string> $counted_from
 * @property ClearableOption<string> $place
 * @property ClearableOption<string> $place_line
 * @property ClearableOption<string> $files_wanted_at
 * @property ClearableOption<string> $files_fixed_at
 * @property ClearableOption<string> $silent_at
 * @property ClearableOption<string> $replaced_at
 * @property-read DriverRun|null $run
 *
 * @method static \App\Engine\Domains\ModelQuery<static> aheadOf(Process $process)
 * @method static \App\Engine\Domains\ModelQuery<static> awaitingContainer()
 * @method static \App\Engine\Domains\ModelQuery<static> awaitingStart()
 * @method static \App\Engine\Domains\ModelQuery<static> besideTheAgent()
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> earlierRunsOf(string $repeatKey, Process $process)
 * @method static \App\Engine\Domains\ModelQuery<static> ended()
 * @method static \App\Engine\Domains\ModelQuery<static> endedLastFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> endedLastFirstWithAndWithoutName()
 * @method static \App\Engine\Domains\ModelQuery<static> endedLastOfEach(string $subject, list<string> $actorIds, int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forDriverCalls(string $runId, list<string> $driverCallIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forRun(string $runId, string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forWork(\App\Engine\Records\RecordReference $work)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingTerms(list<string> $attributes, \App\Engine\Search\Dto\SearchTerms $terms)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> inBackground()
 * @method static \App\Engine\Domains\ModelQuery<static> inBackgroundOf(string $subject)
 * @method static \App\Engine\Domains\ModelQuery<static> inHostRun(string $runId)
 * @method static \App\Engine\Domains\ModelQuery<static> inIdOrderAfter(string $id)
 * @method static \App\Engine\Domains\ModelQuery<static> inLineWithRuns()
 * @method static \App\Engine\Domains\ModelQuery<static> inPlaceLine(string $line)
 * @method static \App\Engine\Domains\ModelQuery<static> inRuns()
 * @method static \App\Engine\Domains\ModelQuery<static> inRunsFor(string $subject)
 * @method static \App\Engine\Domains\ModelQuery<static> inRunsForOrOfActors(string $subject, list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> inTurnOrder()
 * @method static \App\Engine\Domains\ModelQuery<static> inWorkScope(string $workScopeId)
 * @method static \App\Engine\Domains\ModelQuery<static> measuredRepeatsOf(list<string> $repeatKeys)
 * @method static \App\Engine\Domains\ModelQuery<static> movedToBackgroundAs(string $runId, string $backgroundId)
 * @method static \App\Engine\Domains\ModelQuery<static> movedToBackgroundBy(string $runId, string $driverCallId)
 * @method static \App\Engine\Domains\ModelQuery<static> movedToBackgroundIn(string $runId)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> ofToolCalls(list<string> $toolCallIds)
 * @method static \App\Engine\Domains\ModelQuery<static> onExecutionHost(\App\Engine\Options\Option<string> $host)
 * @method static \App\Engine\Domains\ModelQuery<static> onMachineOf(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> pendingInBackground()
 * @method static \App\Engine\Domains\ModelQuery<static> pendingInTurnOf(\App\Engine\Sessions\Models\DriverRun $run)
 * @method static \App\Engine\Domains\ModelQuery<static> pendingWithRunsOf(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> queuedBefore(int $order)
 * @method static \App\Engine\Domains\ModelQuery<static> queuedInBackground()
 * @method static \App\Engine\Domains\ModelQuery<static> readyForMachine(string $key, string $machineId)
 * @method static \App\Engine\Domains\ModelQuery<static> reportedStarted()
 * @method static \App\Engine\Domains\ModelQuery<static> runningBefore(list<string> $hostRunIds, \Illuminate\Support\Carbon $before)
 * @method static \App\Engine\Domains\ModelQuery<static> runningInBackground()
 * @method static \App\Engine\Domains\ModelQuery<static> runningInBackgroundIn(string $runId)
 * @method static \App\Engine\Domains\ModelQuery<static> runningInFolders(list<string> $folders)
 * @method static \App\Engine\Domains\ModelQuery<static> runningInForegroundOf(string $runId)
 * @method static \App\Engine\Domains\ModelQuery<static> runningUnseenBy(string $runId, list<string> $liveIds, \Illuminate\Support\Carbon $before)
 * @method static \App\Engine\Domains\ModelQuery<static> short()
 * @method static \App\Engine\Domains\ModelQuery<static> startedByTool()
 * @method static \App\Engine\Domains\ModelQuery<static> startedSince(\Carbon\CarbonInterface $time)
 * @method static \App\Engine\Domains\ModelQuery<static> startingAtOnce()
 * @method static \App\Engine\Domains\ModelQuery<static> stoppingInCall(string $toolCallId)
 * @method static \App\Engine\Domains\ModelQuery<static> stoppingOrStoppedInCall(string $toolCallId)
 * @method static \App\Engine\Domains\ModelQuery<static> takingPlaceOf(string $key)
 * @method static \App\Engine\Domains\ModelQuery<static> textNamedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> unchangedSince(\Illuminate\Support\Carbon $since)
 * @method static \App\Engine\Domains\ModelQuery<static> underReviewNamedBy(list<string> $ids, list<int> $numbers)
 * @method static \App\Engine\Domains\ModelQuery<static> usingQueueSlot()
 * @method static \App\Engine\Domains\ModelQuery<static> visibleTo(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> withMachineRuns()
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> withOutputEnd()
 * @method static \App\Engine\Domains\ModelQuery<static> withReference(string $reference)
 * @method static \App\Engine\Domains\ModelQuery<static> withToolCall(string $runId, string $toolCallId)
 * @method static \App\Engine\Domains\ModelQuery<static> withoutNumberOrEndedBefore(\Carbon\CarbonInterface $time)
 * @method static \App\Engine\Domains\ModelQuery<static> withoutOutput()
 *
 * @mixin \Eloquent
 */
#[FoundLast]
#[Table('processes')]
#[KeepsNewest(self::KEPT)]
#[Searchable('name', 'command')]
#[SequenceNumber('number', isAutomatic: false)]
#[SequenceNumber('queue_order', isAutomatic: false)]
#[FoundAs(Icon::Terminal, 'core.process.search_type')]
#[WrittenBy]
final class Process extends RootModel implements
    AddressedRecord,
    NumberedReference,
    PrivateRecord,
    Prunable,
    PrunedByCommand,
    SearchableRecord
{
    use BelongsToOneActor;
    use MatchesNumber;
    use MatchesWords {
        namedFirst as protected textNamedFirst;
    }
    use ProcessRelationApi;
    use SharedWithItsUser;

    /**
     * The column that names a process in search.
     */
    protected const string WORDS_COLUMN = 'name';

    /**
     * The key of the setting that holds how many commands of agents are kept.
     */
    public const string KEPT = 'engine.processes_kept';

    /**
     * How many are kept unless a user says otherwise.
     */
    public const int KEPT_DEFAULT = 1000;

    /**
     * The most characters a process name holds, as its column does.
     */
    public const int NAME_CHARACTERS_LIMIT = 120;

    /**
     * The seconds a command has to start after it got its place in the line, before its start counts as lost.
     */
    private const int START_SECONDS = 180;

    /**
     * Where the turns of agents begin in the order of the line, so whatever a person starts goes before them.
     */
    private const int AGENTS_ORDER = 1 << 40;

    /**
     * The most characters of an output a reader of its end gets.
     */
    public const int OUTPUT_END_CHARACTER_LIMIT = 32768;

    /**
     * The first exit code that says a signal ended a command, as the one of a machine that ran out of memory.
     */
    private const int SIGNAL_CODES_FROM = 128;

    /**
     * The most lines the notice of an end quotes.
     */
    private const int QUOTED_LINES_LIMIT = 15;

    /**
     * The most characters the notice of an end quotes.
     */
    private const int QUOTED_CHARACTERS_LIMIT = 1500;

    /**
     * The columns a reader shows of a process, without its output.
     */
    private const array SHOWN_COLUMNS = [
        'id',
        'actor_id',
        'run_id',
        'tool_call_id',
        'command',
        'status',
        'started_at',
        'waiting_since',
        'counted_from',
        'queue_order',
        'name',
        'number',
        'exit_code',
        'execution_host',
        'place',
        'place_line',
        'working_folder',
        'type',
        'source',
        'stop_requested_at',
        'idle_minutes',
        'stop_reason',
        'stopper_actor_id',
        'is_short',
        'is_external',
        'journal_work',
        'work_subject',
        'added_subjects',
        'repeat_key',
        'memory_megabytes',
        'memory_bytes',
        'is_memory_incomplete',
        'silent_at',
        'created_at',
        'updated_at',
    ];

    /**
     * The columns a hit of a search needs, among them each from which the page of the process is worked out.
     */
    private const array FOUND_COLUMNS = [
        'id',
        'actor_id',
        'run_id',
        'journal_work',
        'work_subject',
        'added_subjects',
        'number',
        'name',
        'command',
        'created_at',
    ];

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => ProcessStatus::Running,
        'type' => ProcessType::Command,
        'source' => ProcessSource::Shell,
        'queue_order' => 0,
        'is_short' => false,
        'is_external' => false,
        'added_subjects' => '[]',
        'is_memory_incomplete' => false,
        'is_end_quoted' => false,
    ];

    /**
     * Its place in the queue, the times of its reviews, the native key and the work of the journal it does are internal
     * to the engine.
     *
     * @var list<string>
     */
    protected $hidden = [
        'execution_host',
        'place',
        'place_line',
        'files_wanted_at',
        'files_fixed_at',
        'queue_order',
        'is_short',
        'is_external',
        'asked_at',
        'silent_at',
        'replaced_at',
        'kept_at',
        'without_reply_since',
        'stop_failed_at',
        'native_key',
        'journal_work',
        'work_subject',
        'added_subjects',
        'turn_id',
        'memory_bytes',
        'is_memory_incomplete',
        'memory_megabytes',
        'repeat_key',
        'is_end_quoted',
    ];

    /**
     * @column added_subjects list<string>
     * @column stop_reason \App\Engine\Options\ClearableOption<\App\Engine\Shell\Enums\StopReason>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => ProcessStatus::class,
            'type' => ProcessType::class,
            'source' => ProcessSource::class,
            'run_id' => ClearableOption::class,
            'execution_host' => ClearableOption::class,
            'place' => ClearableOption::class,
            'place_line' => ClearableOption::class,
            'files_wanted_at' => ClearableOption::class,
            'files_fixed_at' => ClearableOption::class,
            'journal_work' => ClearableOption::class,
            'work_subject' => ClearableOption::class,
            'added_subjects' => 'array',
            'turn_id' => ClearableOption::class,
            'started_at' => ClearableOption::class,
            'waiting_since' => ClearableOption::class,
            'counted_from' => ClearableOption::class,
            'output' => ClearableOption::class,
            'name' => ClearableOption::class,
            'exit_code' => ClearableOption::class,
            'working_folder' => ClearableOption::class,
            'native_key' => ClearableOption::class,
            'asked_at' => ClearableOption::class,
            'silent_at' => ClearableOption::class,
            'replaced_at' => ClearableOption::class,
            'kept_at' => ClearableOption::class,
            'looked_at' => ClearableOption::class,
            'without_reply_since' => ClearableOption::class,
            'is_short' => 'boolean',
            'is_external' => 'boolean',
            'stop_requested_at' => ClearableOption::class,
            'stop_failed_at' => ClearableOption::class,
            'idle_minutes' => ClearableOption::class,
            'stop_reason' => ClearableOption::asCast(StopReason::class),
            'stopper_actor_id' => ClearableOption::class,
            'number' => ClearableOption::class,
            'memory_bytes' => ClearableOption::class,
            'is_memory_incomplete' => 'boolean',
            'is_end_quoted' => 'boolean',
            'memory_megabytes' => ClearableOption::class,
            'repeat_key' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Creates the process running the command in the run, as the run's actor.
     */
    public static function create(Actor $actor, DriverRun $run, CreateProcessData $data): self
    {
        $process = new self();

        $process->fillFromData($data);

        $process->started_at = now();

        $process->saveIn($actor, $run);

        return $process;
    }

    /**
     * Creates the background process of a shell command a native child runs since its request, in the child's own run,
     * or else in the run of the driver that started it, where it keeps the key of the child.
     */
    public static function createOfNative(Actor $actor, DriverRun $run, DriverRunHookCall $request): self
    {
        $process = new self();

        $process->source = ProcessSource::Moved;
        $process->tool_call_id = $request->id;
        $process->command = $request->shellCommand()->get();
        $process->name = self::nameOf($request->shellPurpose()->getOrElse($process->command));
        $process->started_at = $request->created_at;

        if (! $run->isObserved()) {
            $process->native_key = $request->native_key;
        }

        $process->saveIn($actor, $run);

        $process->raise(new BackgroundProcessCreated($process->id, $process->actor_id, $process->isOfNative()));

        return $process;
    }

    /**
     * Creates a process that runs beside the agent's turns; its own id stands in for the tool call a shell command has.
     *
     * @param  Actor  $actor
     * @param  DriverRun  $run
     * @param  ProcessReadiness  $readiness
     * @param  CreateBackgroundProcessData  $data
     * @return self
     */
    public static function createInBackground(
        Actor $actor,
        DriverRun $run,
        ProcessReadiness $readiness,
        CreateBackgroundProcessData $data,
    ): self {
        self::assertStartableIn($actor, $run, $readiness);

        $process = new self();

        $process->fillFromData($data);

        $process->source = ProcessSource::Tool;
        $process->repeat_key = self::repeatKeyOf($readiness->projectKey, $data->command);

        $process->putInLine();

        foreach ($readiness->place as $place) {
            $process->goTo($place);
        }

        $process->saveIn($actor, $run);

        $process->raise(new BackgroundProcessCreated($process->id, $process->actor_id, $process->isOfNative()));

        $last = self::query()->withoutOutput()->earlierRunsOf($process->repeat_key->get(), $process)->first();

        if ($last?->wasSilent()) {
            $process->silent_at = now();

            $process->save();

            $process->raiseSilence();
        }

        foreach ($readiness->place as $place) {
            $process->raise(new ProcessFilesWanted($process->id, $run->id, $place->machineId));
        }

        return $process;
    }

    /**
     * Creates a process that does work of the journal itself, for the actor that set it off. It has no run.
     */
    public static function createOfJournal(Actor $actor, CreateJournalProcessData $data, LineTurn $turn): self
    {
        $process = new self();

        $process->fillFromData($data);

        $process->source = ProcessSource::Journal;

        $process->putInLine($turn);
        $process->setActor($actor);
        $process->assignNumber();

        $process->save();

        $process->raise(new BackgroundProcessCreated($process->id, $process->actor_id, isOfNative: false));

        if ($turn->is(LineTurn::Person)) {
            $process->moveUpNextInLine();
        }

        return $process;
    }

    // ----------[ Mutations ]----------

    /**
     * Has the process count for one more subject, whose message reached the turn that started it.
     */
    public function addSubject(string $subject): void
    {
        $added = Container::getInstance()->make(AddedProcessSubjects::class);

        // A command that is done again reads anew: what it added before was taken back with it.
        $added->forget($this->id);

        $counted = [
            ...$this->foundRun()->map(static fn (DriverRun $run): string => $run->subject),
            ...$this->addedSubjects(),
        ];

        if (in_array($subject, $counted, strict: true)) {
            return;
        }

        ProcessSubject::keep($this, $subject);

        $added->forget($this->id);
    }

    /**
     * Deletes those of the processes that ended, and gives the ids of the ones that went.
     *
     * @param  list<string>  $ids
     * @return list<string>
     */
    public static function prune(array $ids): array
    {
        $endedIds = self::query()->ended()->whereKey($ids)->pluck('id')->values()->all();

        self::query()->whereKey($endedIds)->delete();

        return $endedIds;
    }

    /**
     * Reserves a running slot for the queued process.
     */
    public function reserve(): void
    {
        $this->status = ProcessStatus::Running;

        $this->save();

        $this->moveUpNextInLine();
    }

    /**
     * Whether it takes no place in the line: a type that starts at once, or work that runs on another machine.
     */
    public function startsAtOnce(): bool
    {
        return $this->type->startsAtOnce() || $this->is_external;
    }

    /**
     * Lets a new process run that nobody in the line waits behind.
     */
    public function startWithoutPlace(): void
    {
        $this->status = ProcessStatus::Running;

        $this->save();
    }

    /**
     * Takes the process whose container is replaced out of its run, until it is started again in the new one with the
     * same number.
     */
    public function awaitNewContainer(): void
    {
        $this->assertPending();

        $this->status = ProcessStatus::Queued;
        $this->replaced_at = now();

        $this->clearAll(
            $this->started_at,
            $this->counted_from,
            $this->waiting_since,
            $this->asked_at,
            $this->without_reply_since,
            $this->output,
        );

        $this->save();

        $this->raise(new ProcessWaitChanged($this->id, $this->actor_id));
    }

    /**
     * Records when the background runner first reported the command starting.
     */
    public function recordStart(): void
    {
        $this->started_at = now();

        $this->save();

        $this->raise(new ProcessStarted($this->id, $this->actor_id));
    }

    /**
     * Stops the clock while the process waits for something elsewhere, and starts it again where it was once its work
     * goes on; one that ended or already stands so stays as it is.
     */
    public function recordWait(bool $isWaiting): void
    {
        if (! $this->isRunning() || $this->isWaiting() === $isWaiting) {
            return;
        }

        if ($isWaiting) {
            $this->waiting_since = now()->toIso8601String();
        } else {
            $this->endWait();
        }

        $this->save();

        $this->raise(new ProcessWaitChanged($this->id, $this->actor_id));
    }

    /**
     * Records the output and exit code, using the stopped status when a stop was requested.
     */
    public function finish(FinishProcessData $data): void
    {
        $this->assertRunning();

        $this->fillFromData($data);

        foreach ($data->memory as $memory) {
            $this->memory_bytes = $memory->bytes;
            $this->is_memory_incomplete = $memory->isIncomplete;
        }

        $status = $this->stopping()->isRequested() ? ProcessStatus::Stopped : ProcessStatus::Finished;

        $this->endAs($status);
    }

    /**
     * Marks the running shell command as background work, as its driver moved it there, named by the description its
     * agent gave, or else by its command; a process that is background work already, or ended, stays as it is.
     */
    public function moveToBackground(): void
    {
        if ($this->isInBackground() || ! $this->isRunning()) {
            return;
        }

        $this->source = ProcessSource::Moved;
        $this->name = self::nameOf($this->purpose()->getOrElse($this->command));

        $this->assignNumber();
        $this->save();

        $this->raise(new BackgroundProcessCreated($this->id, $this->actor_id, $this->isOfNative()));
    }

    /**
     * Stops the process, with what it printed until then.
     *
     * @param  StopProcessData  $data
     * @param  bool  $isEndUnknown  whether its commands could not be reached, so nobody knows that they ended
     */
    public function stop(StopProcessData $data, bool $isEndUnknown = false): void
    {
        $this->assertPending();

        $this->fillFromData($data);

        $this->endAs(ProcessStatus::Stopped, $isEndUnknown);
    }

    /**
     * Records that the files the process runs from on its machine are stored, so it can be given away.
     */
    public function fixFiles(): void
    {
        $this->assertPending();

        $this->files_fixed_at = now();

        $this->save();
    }

    /**
     * Ends a process whose machine never ran it, with why.
     */
    public function endUnstarted(string $reason): void
    {
        $this->assertPending();
        $this->assertUnstarted();

        $this->output = new Some($reason);
        $this->exit_code = new Some(StartProcess::NOT_STARTED);

        $this->endAs(ProcessStatus::Finished);
    }

    /**
     * Changes what the process is for; refuses one that ended, and one that goes to another machine.
     */
    public function updateWith(UpdateProcessData $data): void
    {
        $this->assertPending();
        $this->assertTypeChangeable();

        $this->fillFromData($data);
        $this->save();

        $this->raise(new ProcessTypeUpdated($this->id, $this->actor_id));
    }

    /**
     * Requests a review of the process from its agent. Without a reply it is stopped the minutes after the first of the
     * reviews that wait for one.
     */
    public function requestReview(ProcessActivityData $activity, int $replyMinutes): void
    {
        $this->assertRunning();

        $review = $this->review();

        $this->asked_at = now();

        if (! $review->isUnanswered()) {
            $this->without_reply_since = now()->toIso8601String();
        }

        $this->save();

        $event = new ProcessReviewRequested(
            $this->id,
            $this->actor_id,
            $this->subject(),
            $this->shownName(),
            $activity,
            $review->minutesLeftOf($replyMinutes),
            $this->isOfNative(),
            $review->isRequested(),
            $this->number,
        );

        $this->raise($event);
    }

    /**
     * Starts the time of the command again, as its agent still needs it.
     */
    public function keep(): void
    {
        $this->assertRunning();

        $this->kept_at = now();

        $this->without_reply_since->clear();

        $this->save();

        $this->raise(new ProcessKept($this->id, $this->actor_id));
    }

    /**
     * Keeps that the agent looked at the process at the time, when a review waits for that.
     */
    public function lookAt(CarbonInterface $time): void
    {
        if ($this->review()->isAwaitingLook($time)) {
            $this->looked_at = $time;

            $this->save();
        }
    }

    /**
     * Keeps why the command is stopped, and who requested that, unless it ended or its end was requested before.
     *
     * @param  StopReason  $reason
     * @param  Option<Actor>  $stopper
     */
    public function keepStopReason(StopReason $reason, Option $stopper = new None()): void
    {
        if (! $this->needsStopReason()) {
            return;
        }

        $this->stop_reason = $reason;
        $this->stopper_actor_id = $stopper->map(static fn (Actor $actor): string => $actor->actorId());

        $this->save();
    }

    /**
     * Keeps what the command printed, as its driver reports that before the command ended.
     *
     * @param  Option<string>  $output
     */
    public function keepOutput(Option $output = new None()): void
    {
        foreach ($output as $printed) {
            $this->output = $printed;

            $this->save();
        }
    }

    /**
     * Records that the process works while its output stands still, and raises the event once for it.
     */
    public function recordSilence(): void
    {
        if (! $this->isRunning() || $this->wasSilent()) {
            return;
        }

        $this->silent_at = now();

        $this->save();

        $this->raiseSilence();
    }

    /**
     * Requests the end of the command; it runs, and keeps its place, until its end is known or its stop failed.
     */
    public function requestStop(): void
    {
        $this->assertRunning();

        $this->stop_requested_at = now();

        $this->stop_failed_at->clear();

        $this->save();

        $this->raise(new ProcessStopRequested($this->id, $this->actor_id));
    }

    /**
     * Records that the journal stops the command as it did nothing for the minutes.
     */
    public function recordIdle(StopIdleProcessData $data): void
    {
        $this->assertRunning();

        $this->fillFromData($data);

        $this->save();
    }

    /**
     * Records that the end of the command was requested, unless it was before; refuses one that ended.
     */
    public function requestStopOnce(): void
    {
        $this->assertRunning();

        if (! $this->stopping()->isRequested()) {
            $this->requestStop();
        }
    }

    /**
     * Records that the command still runs after its end was requested.
     */
    public function failStop(): void
    {
        $this->assertRunning();

        $this->stop_failed_at = now();

        $this->save();

        $event = new ProcessStopFailed(
            $this->id,
            $this->actor_id,
            $this->subject(),
            $this->shownName(),
            $this->number,
        );

        $this->raise($event);
    }

    // ----------[ Relations ]----------

    /**
     * The driver run the process runs in; none for work of the journal itself.
     *
     * @return BelongsTo<DriverRun, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(DriverRun::class, 'run_id');
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the process runs now: it started, and has not ended.
     */
    public function isRunning(): bool
    {
        return $this->status->is(ProcessStatus::Running);
    }

    /**
     * Whether the process was noted to work while its output stood still.
     */
    public function wasSilent(): bool
    {
        return $this->silent_at->isDefined();
    }

    /**
     * Whether the running process says it waits for something elsewhere.
     */
    public function isWaiting(): bool
    {
        return $this->waiting_since->isDefined();
    }

    /**
     * Whether the process runs in a container of an agent, as the run it was started in says.
     */
    public function worksInAgentContainer(): bool
    {
        return $this->foundRun()
            ->filter(static fn (DriverRun $run): bool => $run->worksInAgentContainer())
            ->isDefined();
    }

    /**
     * Whether the process does work of the journal itself, and runs in no run of an agent.
     */
    public function isJournalWork(): bool
    {
        return $this->journal_work->isDefined();
    }

    /**
     * Whether the process started after the time, or has not reported its start yet.
     */
    public function isStartedAfter(CarbonInterface $time): bool
    {
        return $this->started_at
            ->filter(static fn (string $startedAt): bool => CarbonImmutable::parse($startedAt)->lte($time))
            ->isEmpty();
    }

    /**
     * Whether the process runs on the machine of the journal itself, not on a connected machine or the terminal of a
     * server.
     *
     * @param  bool  $isOnServer
     * @return bool
     */
    public function runsOnJournalMachine(bool $isOnServer): bool
    {
        if ($this->execution_host->isDefined() || $this->isPlaced()) {
            return false;
        }

        return ! $isOnServer || $this->isJournalWork() || $this->worksInAgentContainer();
    }

    /**
     * Whether the terminal the process runs at is gone, so nothing can start it. A container starts again.
     */
    public function isMachineGone(): bool
    {
        return ! $this->isPlaced() && ! $this->worksInAgentContainer() && $this->foundRun()
            ->filter(static fn (DriverRun $run): bool => $run->machineRun()->is_ended)
            ->isDefined();
    }

    /**
     * Whether the terminal the process runs at is open, so its waiter can end programs there.
     */
    public function hasOpenTerminal(): bool
    {
        return DriverRun::query()->forActorId($this->machineActorId())->newestFirst()->option()
            ->filterNot(static fn (DriverRun $run): bool => $run->is_ended)
            ->isDefined();
    }

    /**
     * Whether the process runs beside the work of its agent, which does not wait for it.
     */
    public function isInBackground(): bool
    {
        return $this->source->isInBackground();
    }

    /**
     * Whether the process is a shell command of the agent that its driver moved to the background, not one the agent
     * started there.
     */
    public function isMovedByDriver(): bool
    {
        return $this->source->is(ProcessSource::Moved);
    }

    /**
     * Whether the process is meant to stay on.
     */
    public function isServer(): bool
    {
        return $this->type->is(ProcessType::Server);
    }

    /**
     * Whether the process mostly waits, such as for a time or for work that is done elsewhere.
     */
    public function isMeantToWait(): bool
    {
        return $this->is_external || $this->type->is(ProcessType::Monitor);
    }

    /**
     * Whether the driver itself notifies the agent of the end of the process, as it does for a command it moved while
     * its run works.
     */
    public function isEndReportedByDriver(): bool
    {
        return $this->isMovedByDriver() && ! $this->isRunEnded();
    }

    /**
     * Whether the run that reports the end of the process has ended, as it does for a command its driver moved.
     */
    public function isEndedWithRun(): bool
    {
        return $this->isMovedByDriver() && $this->isRunEnded();
    }

    /**
     * Whether the process ended without anything that stopped it, such as a user or a machine without memory.
     */
    public function isEndedByItself(): bool
    {
        return $this->status->is(ProcessStatus::Finished)
            && $this->exit_code->filter(static fn (int $code): bool => $code < self::SIGNAL_CODES_FROM)->isDefined();
    }

    /**
     * Whether the command got its place in the line so long ago that its start should be known by now.
     */
    public function isStartOverdue(): bool
    {
        $latest = now()->subSeconds(self::START_SECONDS);

        return $this->started_at->isEmpty() && Option::fromValue($this->updated_at)
            ->filter(static fn (Carbon $placed): bool => $placed->lessThanOrEqualTo($latest))
            ->isDefined();
    }

    /**
     * Whether the process runs beside the line: it started at once, or could not be stopped.
     */
    public function needsNoSlot(): bool
    {
        return $this->is_external
            || $this->isPlaced()
            || $this->stopping()->hasFailed()
            || $this->type->startsAtOnce();
    }

    /**
     * Whether the process waits for a slot for a short one, or has one.
     *
     * @param  list<string>  $slotHolderIds  the processes that have those slots now
     * @return bool
     */
    public function isInShortLane(array $slotHolderIds = []): bool
    {
        if ($this->status->is(ProcessStatus::Queued)) {
            return $this->is_short;
        }

        return in_array($this->id, $slotHolderIds, true);
    }

    /**
     * Whether the agent replied to the last requested review, which nobody recorded yet: since then it looked at the
     * process, such as by reading it or by writing a message about it.
     */
    public function hasNewReply(): bool
    {
        return $this->review()->hasUnrecordedLook();
    }

    /**
     * Whether the process runs on a machine its place gives it, not beside its agent.
     */
    public function isPlaced(): bool
    {
        return $this->place->isDefined();
    }

    /**
     * Whether a native child of the agent started the process, one without a run of its own.
     */
    public function isOfNative(): bool
    {
        return $this->native_key->isDefined();
    }

    // ----------[ Getters ]----------

    /**
     * The processes without what they printed, as a hit of a search shows none of it.
     *
     * @return ModelQuery<static>
     */
    #[Override]
    public static function searchedQuery(): ModelQuery
    {
        return self::query()->withoutOutput();
    }

    /**
     * Every command that ended, those kept longest first; one that runs or waits in the queue is kept, as is one with a
     * number for a day. Commands with a name and plain shell lines take turns, so shell lines never push out the others.
     *
     * @return ModelQuery<self>
     */
    #[Override]
    public function prunable(): ModelQuery
    {
        return self::query()
            ->ended()
            ->withoutNumberOrEndedBefore(now()->subDay())
            ->endedLastFirstWithAndWithoutName();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pruneCommand(array $ids): PruneProcessesCommand
    {
        return new PruneProcessesCommand($ids);
    }

    /**
     * The lane the process runs or waits in; none for one that ended. A short one past the slots for them uses a long one.
     *
     * @param  list<string>  $shortSlotHolderIds  the processes that have the slots for short ones now
     * @return Option<ProcessLane>
     */
    public function laneBeside(array $shortSlotHolderIds = []): Option
    {
        return Option::when($this->status->isPending(), fn (): ProcessLane => match (true) {
            $this->is_external, $this->isPlaced() => ProcessLane::Elsewhere,
            $this->needsNoSlot() => ProcessLane::Outside,
            $this->isInShortLane($shortSlotHolderIds) => ProcessLane::Short,
            default => ProcessLane::Long,
        });
    }

    /**
     * The moment its time counts from: its start, moved up by as long as it waited for something elsewhere.
     *
     * @return Option<string>
     */
    public function countedFrom(): Option
    {
        return $this->counted_from->orElse($this->started_at);
    }

    /**
     * The whole minutes the process runs, without the time it waited in line or for something elsewhere.
     */
    public function minutesRunning(): int
    {
        $running = new ElapsedTime($this->countedFrom());

        return $this->waiting_since
            ->map(static fn (string $since): int => $running->minutesAt(Carbon::parse($since)))
            ->getOrCall($running->minutes(...));
    }

    /**
     * The whole minutes since the process was put in line.
     */
    public function minutesQueued(): int
    {
        return (int) $this->created_at?->diffInMinutes(now());
    }

    /**
     * The words the process is shown by: its name, or its command while it has none.
     */
    public function shownName(): string
    {
        return $this->name->getOrElse($this->command);
    }

    /**
     * The page that opens the process where it was started, such as in its chat, else its own among all processes.
     */
    #[Override]
    public function address(): string
    {
        $pages = app(Journal::class)->extensions()->implementing(ProcessAddress::class)->make();

        foreach ($pages as $page) {
            foreach ($page->addressOf($this->subject(), $this->id) as $address) {
                return $address;
            }
        }

        return route('settings.processes.show', $this->id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openLabel(): string
    {
        return __('core.process.open');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchHit(): SearchHit
    {
        $record = RecordReference::of($this);
        $number = __('core.process.number', ['number' => $this->number->get()]);

        $title = __('core.process.search_title', [
            'process' => $number,
            'name' => $this->shownName(),
        ]);

        return new SearchHit($record, $title, $this->address());
    }

    /**
     * Gives the id of the process a tool names by id or number.
     */
    #[Override]
    public static function idNamedBy(string $reference): string
    {
        foreach (self::numberNamedBy($reference) as $number) {
            $id = (string) self::query()->withNumber($number)->value('id');

            return Option::fromValue($id)->getOrThrow(RecordMissing::of(self::class));
        }

        return Str::chopStart($reference, ['process:', 'command:']);
    }

    /**
     * The actor whose container or terminal runs the process: its own, or for a native child that of the agent whose
     * driver started it.
     */
    public function machineActorId(): string
    {
        return $this->foundRun()
            ->map(static fn (DriverRun $run): string => $run->machineRun()->actor_id)
            ->getOrElse($this->actor_id);
    }

    /**
     * The id of the run whose machine runs the process, or of the process itself for work of the journal.
     */
    public function machineRunId(): string
    {
        return $this->foundRun()
            ->map(static fn (DriverRun $run): string => $run->machineRun()->id)
            ->getOrElse($this->id);
    }

    /**
     * Where the command of the process runs; none for one that no run started.
     *
     * @return Option<CommandPlace>
     */
    public function commandPlace(): Option
    {
        return $this->foundRun()->map(
            fn (DriverRun $run): CommandPlace => CommandPlace::ofRun($this->execution_host, $run->type),
        );
    }

    /**
     * What runs the process: the driver of the run it was started in, or the journal itself.
     *
     * @return class-string<ProcessHost>
     */
    public function processDriver(): string
    {
        return $this->foundRun()
            ->map(static fn (DriverRun $run): string => $run->processDriver())
            ->getOrElse(JournalHost::class);
    }

    /**
     * How far the reviews of the process are, which its agent answers while it runs long.
     */
    public function review(): ProcessReview
    {
        return new ProcessReview(
            $this->countedFrom(),
            $this->asked_at,
            $this->kept_at,
            $this->without_reply_since,
            $this->looked_at,
        );
    }

    /**
     * How far the stop of the process is.
     */
    public function stopping(): ProcessStop
    {
        return new ProcessStop($this->stop_requested_at, $this->stop_failed_at, $this->stop_reason);
    }

    /**
     * Where the process runs: on the machine of its own run, or for a native child on that of the agent whose driver
     * started it.
     */
    public function location(): ProcessLocation
    {
        return new ProcessLocation(
            $this->id,
            $this->processDriver(),
            $this->machineActorId(),
            $this->machineRunId(),
            $this->place,
            Option::when($this->isPlaced(), fn (): string => $this->execution_host->get()),
        );
    }

    /**
     * What the process is for: what its run works on, such as an inbox, or what the work of the journal is shown with, and
     * the record it works on when no chat shows it.
     */
    public function subject(): string
    {
        return $this->shownSubject()->getOrCall(fn (): string => $this->journal_work->get());
    }

    /**
     * Whose process it is, what it is shown with and what else its turn counted for; none for work of the journal no chat shows.
     *
     * @return Option<ProcessOrigin>
     */
    public function origin(): Option
    {
        return $this->shownSubject()
            ->map(fn (string $subject): ProcessOrigin => new ProcessOrigin(
                $this->actor_id,
                $subject,
                $this->addedSubjects(),
            ));
    }

    /**
     * What else had reached its turn when it was started, and what reached that turn since.
     *
     * @return list<string>
     */
    public function addedSubjects(): array
    {
        $added = Container::getInstance()->make(AddedProcessSubjects::class)->read($this->id);

        return array_values(array_unique([...$this->added_subjects, ...$added]));
    }

    /**
     * The record the process works on for the journal itself; none for a process of an agent.
     *
     * @return Option<RecordReference>
     */
    public function journalWork(): Option
    {
        return $this->journal_work->map(RecordReference::fromText(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ProcessResource
    {
        return ProcessResource::from($this);
    }

    /**
     * The most memory the process held at one moment; none while it runs, and when nothing measured it.
     *
     * @return Option<UsedMemoryData>
     */
    public function usedMemory(): Option
    {
        return $this->memory_bytes->map(fn (int $bytes): UsedMemoryData => UsedMemoryData::from([
            'bytes' => $bytes,
            'isIncomplete' => $this->is_memory_incomplete,
        ]));
    }

    /**
     * The memory the process counts for before anyone knows what it uses: what its agent expects, or else three times as
     * much for a test run or a build of an agent that is not short as for any other.
     */
    public function expectedBytes(): int
    {
        foreach ($this->memory_megabytes as $megabytes) {
            return $megabytes * 1024 ** 2;
        }

        if ($this->isHeavyWork()) {
            return MachineShares::HEAVY_COMMAND_BYTES;
        }

        return intdiv(MachineShares::HEAVY_COMMAND_BYTES, 3);
    }

    /**
     * The place in the shared queue, or zero once the process leaves it. A short one only waits for the short ones, as
     * they have a slot of their own.
     */
    public function queuePosition(): int
    {
        if ($this->status->isNot(ProcessStatus::Queued)) {
            return 0;
        }

        $waiting = self::query()->queuedInBackground();

        if ($this->isPlaced()) {
            return $waiting->inPlaceLine($this->place_line->get())->queuedBefore($this->queue_order)->count() + 1;
        }

        return $waiting->onExecutionHost($this->execution_host)->aheadOf($this)->count() + 1;
    }

    /**
     * The place in the shared queue of each of the processes that waits in it, by its id. A short one only counts the short
     * ones, as in queuePosition().
     *
     * @param  list<string>  $processIds
     * @return array<string, int>
     */
    public static function queuePositions(array $processIds): array
    {
        if ($processIds === []) {
            return [];
        }

        $lastShown = self::query()->queuedInBackground()
            ->whereIn('id', $processIds)
            ->selectRaw('max(queue_order)')
            ->toBase();

        $waiting = self::query()->queuedInBackground()
            ->where('queue_order', '<=', $lastShown)
            ->select('id')
            ->selectRaw(<<<'SQL'
                case
                    when place_line is not null
                    then row_number() over (partition by place_line order by queue_order, id)
                    when is_short
                    then row_number() over (partition by execution_host, place_line, is_short order by queue_order, id)
                    else row_number() over (partition by execution_host, place_line order by queue_order, id)
                end as position
                SQL)
            ->toBase();

        return self::query()
            ->fromSub($waiting, 'waiting')
            ->whereIn('id', $processIds)
            ->toBase()
            ->pluck('position', 'id')
            ->map(static fn (mixed $position): int => (int) $position)
            ->all();
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a background process of a run that is not the actor's own, or one its launcher cannot start now.
     *
     * @param  Actor  $actor
     * @param  DriverRun  $run
     * @param  ProcessReadiness  $readiness
     *
     * @throws ProcessRefused
     */
    private static function assertStartableIn(Actor $actor, DriverRun $run, ProcessReadiness $readiness): void
    {
        if ($run->actor_id !== $actor->actorId()) {
            throw ProcessRefused::noActiveRun();
        }

        foreach ($readiness->refusal as $reason) {
            throw ProcessRefused::notReady($reason);
        }
    }

    /**
     * Refuses a process that has ended already.
     */
    private function assertPending(): void
    {
        if (! $this->status->isPending()) {
            throw ProcessRefused::finished($this->shownName());
        }
    }

    /**
     * Refuses the new type of a process that goes to another machine, as its type decided that it may.
     */
    private function assertTypeChangeable(): void
    {
        if ($this->isPlaced()) {
            throw ProcessRefused::typeFixed($this->shownName());
        }
    }

    /**
     * Refuses a process that reported its start.
     */
    private function assertUnstarted(): void
    {
        if ($this->started_at->isDefined()) {
            throw ProcessRefused::started($this->shownName());
        }
    }

    /**
     * Asserts that the process runs.
     */
    private function assertRunning(): void
    {
        if (! $this->isRunning()) {
            throw ProcessRefused::finished($this->shownName());
        }
    }

    // ----------[ Internals ]----------

    /**
     * Ends a wait: the moment the time counts from moves up by as long as it waited.
     */
    private function endWait(): void
    {
        foreach ($this->waiting_since as $since) {
            $seconds = (int) Carbon::parse($since)->diffInSeconds(now());

            foreach ($this->countedFrom() as $from) {
                $this->counted_from = Carbon::parse($from)->addSeconds($seconds)->toIso8601String();
            }

            $this->waiting_since->clear();
        }
    }

    /**
     * What is the same for the same words in the same project; how many blanks stand between two words says nothing.
     */
    private static function repeatKeyOf(string $projectKey, string $command): string
    {
        $words = preg_replace('/[ \t]+/', ' ', trim($command));

        return hash('sha256', "{$projectKey}\n{$words}");
    }

    /**
     * The name of a process that got none: the start of its description, or of its command.
     */
    private static function nameOf(string $words): string
    {
        return mb_strimwidth($words, 0, self::NAME_CHARACTERS_LIMIT, '…');
    }

    /**
     * Raises the event of a silent process.
     */
    private function raiseSilence(): void
    {
        $this->raise(new ProcessRanSilently(
            $this->id,
            $this->actor_id,
            $this->subject(),
            $this->shownName(),
            $this->command,
            $this->number,
        ));
    }

    /**
     * The description the agent gave its shell command, in the request the process came from.
     *
     * @return Option<string>
     */
    private function purpose(): Option
    {
        return $this->foundRun()
            ->flatMap(fn (DriverRun $run): Option => $run->hookCalls()->whereKey($this->tool_call_id)->option())
            ->flatMap(static fn (DriverRunHookCall $request): Option => $request->shellPurpose());
    }

    /**
     * The run of the process, read once; none for work of the journal itself.
     *
     * @return Option<DriverRun>
     */
    private function foundRun(): Option
    {
        return Option::fromValue($this->run);
    }

    /**
     * What the run works on or the work of the journal is shown with; none for work no chat shows.
     *
     * @return Option<string>
     */
    private function shownSubject(): Option
    {
        return $this->foundRun()
            ->map(static fn (DriverRun $run): Option => new Some($run->subject))
            ->getOrElse($this->work_subject);
    }

    /**
     * Whether it is a test run or a build of an agent that takes long.
     */
    private function isHeavyWork(): bool
    {
        return $this->type->isHeavy() && ! $this->is_short && ! $this->isJournalWork();
    }

    /**
     * Whether the run of the process has ended.
     */
    private function isRunEnded(): bool
    {
        return $this->foundRun()->filter(static fn (DriverRun $run): bool => $run->is_ended)->isDefined();
    }

    /**
     * Puts the new process last in the line, with its own id in place of a tool call.
     */
    private function putInLine(LineTurn $turn = LineTurn::Agents): void
    {
        $this->id = $this->newUniqueId();
        $this->tool_call_id = $this->id;
        $this->status = ProcessStatus::Queued;

        $queue = new SequenceNumber('queue_order', isAutomatic: false);

        $queue->assignTo($this);

        if ($turn->is(LineTurn::Agents)) {
            $this->queue_order += self::AGENTS_ORDER;
        }
    }

    /**
     * Whether nobody requested the end of the command yet, and it did not end.
     */
    private function needsStopReason(): bool
    {
        return $this->status->isPending() && $this->stopping()->needsReason();
    }

    /**
     * Lets every process that waits behind this one report its new place, as this one left the line or joined ahead.
     */
    private function moveUpNextInLine(): void
    {
        $behind = self::query()->queuedInBackground()->where('queue_order', '>', $this->queue_order);

        foreach ($behind->get() as $process) {
            $process->raise(new ProcessMovedUp($process->id, $process->actor_id));
        }
    }

    /**
     * Ends the process in the status.
     */
    private function endAs(ProcessStatus $status, bool $isEndUnknown = false): void
    {
        $wasQueued = $this->status->is(ProcessStatus::Queued);

        $this->status = $status;

        $this->endWait();

        $this->save();

        $this->raise(new ProcessFinished($this->id, $this->actor_id, $this->isInBackground()));

        if ($wasQueued) {
            $this->moveUpNextInLine();
        }

        foreach ($this->name as $name) {
            $exitCode = Option::fromValue($this->exit_code->getOrElse(null))
                ->filterNot(static fn (): bool => $status->is(ProcessStatus::Stopped));

            $event = new BackgroundProcessEnded(
                $this->id,
                $this->actor_id,
                $this->subject(),
                $name,
                $this->isOfNative(),
                $exitCode,
                $isEndUnknown,
                $this->number,
                $this->idle_minutes,
                $this->stop_reason,
                $this->stopper_actor_id,
                $this->isEndReportedByDriver(),
                $this->isJournalWork(),
                lastLines: $this->quotedLines(),
            );

            $this->raise($event);
        }
    }

    /**
     * The last lines it printed, for one whose end is quoted; none for any other, and for one that printed nothing.
     *
     * @return Option<string>
     */
    private function quotedLines(): Option
    {
        if (! $this->is_end_quoted) {
            return new None();
        }

        $printed = new ProcessProgressReader()->withoutSequences($this->output->getOrElse(''));
        $lines = array_slice(explode("\n", rtrim($printed)), -self::QUOTED_LINES_LIMIT);
        $quoted = Str::substr(implode("\n", $lines), -self::QUOTED_CHARACTERS_LIMIT);

        return Option::when(Option::fromValue($quoted)->isDefined(), $quoted);
    }

    /**
     * Has the new process wait for the machine of its place, which waits for nothing on this one, until its files are
     * stored.
     */
    private function goTo(ChosenPlace $place): void
    {
        $this->place = new Some($place->key);
        $this->place_line = new Some($place->line);
        $this->execution_host = new Some($place->machineId);
        $this->files_wanted_at = now();
        $this->is_external = false;
    }

    /**
     * Saves the new process as one of the actor's run, in its working folder.
     */
    private function saveIn(Actor $actor, DriverRun $run): void
    {
        $this->setActor($actor);

        $this->setRun($run);

        $this->work_subject = new Some($run->subject);

        if (! $this->isPlaced()) {
            $this->execution_host = $run->machineRun()->execution_host;
        }

        $this->working_folder = $run->working_folder;
        $this->added_subjects = array_slice($run->subjects(), 1);
        $this->turn_id = $run->turn()->id();

        $isInBackground = $this->isInBackground();

        if ($isInBackground) {
            $this->assignNumber();
        }

        $this->save();

        $this->raise(new ProcessCreated($this->id, $this->actor_id, $isInBackground, $this->isOfNative(), $this->type));
    }

    /**
     * Gives the process its journal number when it goes to the background.
     */
    private function assignNumber(): void
    {
        $sequence = new SequenceNumber('number', isAutomatic: false);

        $sequence->assignTo($this);
    }

    /**
     * The number in a reference such as 12, #12, process 12 or process:12.
     *
     * @param  string  $reference
     * @return Option<int>
     */
    private static function numberNamedBy(string $reference): Option
    {
        if (preg_match('/^(?:process[:\s]+)?#?(\d{1,18})$/i', trim($reference), $found) === 1) {
            return new Some((int) $found[1]);
        }

        return new None();
    }

    /**
     * Limits the processes to those of the run in the turn it is in; one that names no turn counts for each.
     *
     * @param  Builder<self>  $query
     * @param  DriverRun  $run
     */
    private static function limitToTurn(Builder $query, DriverRun $run): void
    {
        $query->where('run_id', $run->id)->where(static function (Builder $turn) use ($run): void {
            $turn->whereNull('turn_id');

            foreach ($run->turn()->id() as $turnId) {
                $turn->orWhere('turn_id', $turnId);
            }
        });
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the processes to the ended ones of these commands in their projects whose memory was measured.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $repeatKeys
     */
    #[Scope]
    protected function measuredRepeatsOf(Builder $query, array $repeatKeys): void
    {
        $query->ended()->whereIn('repeat_key', $repeatKeys)->whereNotNull('memory_bytes');
    }

    /**
     * Limits the processes to those the turn the run is in started and that did not end, those of its native children
     * included.
     *
     * @param  Builder<self>  $query
     * @param  DriverRun  $run
     */
    #[Scope]
    protected function pendingInTurnOf(Builder $query, DriverRun $run): void
    {
        $hosted = DriverRun::query()->where('host_run_id', $run->id)->select('id');
        $pending = self::query()->whereIn('status', ProcessStatus::pending())->select('id');

        $ofHosted = $pending->clone()->whereIn('run_id', $hosted);
        $ofTurn = $pending->where(self::limitToTurn(?, $run));

        FoundByAny::keep($query, [$ofHosted->toBase(), $ofTurn->toBase()]);
    }

    /**
     * Limits the processes to those that ended.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ended(Builder $query): void
    {
        $query->whereNotIn('status', ProcessStatus::pending());
    }

    /**
     * Limits the processes to those of the runs of agents, without the work of the journal itself.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inRuns(Builder $query): void
    {
        $query->whereNotNull('run_id');
    }

    /**
     * Limits the processes to the one that does this work of the journal itself.
     *
     * @param  Builder<self>  $query
     * @param  RecordReference  $work
     */
    #[Scope]
    protected function forWork(Builder $query, RecordReference $work): void
    {
        $query->where('journal_work', $work->toText());
    }

    /**
     * Limits the processes to those of the tool calls; one that runs beside the turns has its own id for that.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $toolCallIds
     */
    #[Scope]
    protected function ofToolCalls(Builder $query, array $toolCallIds): void
    {
        $query->whereIn('tool_call_id', $toolCallIds);
    }

    /**
     * Keeps the process named by its id or number.
     *
     * @param  Builder<self>  $query
     * @param  string  $reference
     */
    #[Scope]
    protected function withReference(Builder $query, string $reference): void
    {
        foreach (self::numberNamedBy($reference) as $number) {
            $query->where('number', $number);

            return;
        }

        $query->whereKey(Str::chopStart($reference, ['process:', 'command:']));
    }

    /**
     * Keeps the numbered processes whose name or command holds what the terms look for, and for a plain search the one
     * the words name by number.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $attributes
     * @param  SearchTerms  $terms
     */
    #[Scope]
    protected function holdingTerms(Builder $query, array $attributes, SearchTerms $terms): void
    {
        $query->whereNotNull('number')
            ->select(self::FOUND_COLUMNS)
            ->with('run');

        if (! $terms->isPlain()) {
            self::keepHolding($query, $attributes, $terms);

            return;
        }

        $query->where(static function (Builder $matches) use ($attributes, $terms): void {
            self::keepHolding($matches, $attributes, $terms);

            foreach (self::numberNamedBy($terms->words) as $number) {
                $matches->orWhere('number', $number);
            }
        });
    }

    /**
     * Puts the process named by its number first, followed by those whose names hold the words.
     *
     * @param  Builder<self>  $query
     * @param  string  $words
     */
    #[Scope]
    protected function namedFirst(Builder $query, string $words): void
    {
        foreach (self::numberNamedBy($words) as $number) {
            $query->orderByRaw('case when number = ? then 0 else 1 end', [$number]);
        }

        $query->scopes(['textNamedFirst' => [$words]]);
    }

    /**
     * Orders the processes by when they last changed, which for an ended one is its end, the newest first, with those
     * that have a name and those without by turns.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function endedLastFirstWithAndWithoutName(Builder $query): void
    {
        $query->orderByRaw('row_number() over (partition by name is null order by updated_at desc, id desc)')
            ->orderByRaw('name is null');
    }

    /**
     * Leaves out the processes with a number that changed after the time, which for an ended one is its end.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $time
     */
    #[Scope]
    protected function withoutNumberOrEndedBefore(Builder $query, CarbonInterface $time): void
    {
        $query->where(static fn (Builder $deletable): Builder => $deletable
            ->whereNull('number')
            ->orWhere('updated_at', '<=', $time));
    }

    /**
     * The processes with only the end of their output, the last characters a reader shows.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withOutputEnd(Builder $query): void
    {
        $query->select(self::SHOWN_COLUMNS)->selectRaw('right(output, 32768) as output');
    }

    /**
     * The processes without their output, for a list that shows none.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withoutOutput(Builder $query): void
    {
        $query->select(self::SHOWN_COLUMNS)->selectRaw('null as output');
    }

    /**
     * Orders the processes as they get their turn: those that run first, then those that wait, each in the order of the
     * line.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inTurnOrder(Builder $query): void
    {
        $query->latest('status')->oldest('queue_order');
    }

    /**
     * Limits the processes to those that ended, the one that ended last first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function endedLastFirst(Builder $query): void
    {
        $query->ended()->latest('updated_at')->latest('id');
    }

    /**
     * Limits the processes to the last ended of the subject and of each actor, up to the limit for each.
     *
     * @param  Builder<self>  $query
     * @param  string  $subject
     * @param  list<string>  $actorIds
     * @param  int  $limit
     */
    #[Scope]
    protected function endedLastOfEach(Builder $query, string $subject, array $actorIds, int $limit): void
    {
        $listed = self::query()->startedByTool()->endedLastFirst()->limit($limit)->select('id');

        $ofActor = $listed->clone()->whereColumn('actor_id', 'holder.id');

        $holders = [json_encode($actorIds, JSON_THROW_ON_ERROR)];

        // The ids take the type of the column, so the index of the actor can be used.
        $holderIds = DB::query()
            ->selectRaw('value::bpchar as id')
            ->fromRaw('json_array_elements_text(?::json)', $holders);

        $ofActors = DB::query()
            ->fromSub($holderIds, 'holder')
            ->joinLateral($ofActor->toBase(), 'found')
            ->select('found.id');

        FoundByAny::keep($query, [$listed->inRunsFor($subject)->toBase(), $ofActors]);
    }

    /**
     * Limits the processes to those of the runs for the subject and those of the actors, wherever these worked.
     *
     * @param  Builder<self>  $query
     * @param  string  $subject
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function inRunsForOrOfActors(Builder $query, string $subject, array $actorIds): void
    {
        $query->where(static fn (Builder $found): Builder => $found->inRunsFor($subject)
            ->orWhereIn('actor_id', $actorIds));
    }

    /**
     * Limits the processes to those of the run that still run in the background.
     *
     * @param  Builder<self>  $query
     * @param  string  $runId
     */
    #[Scope]
    protected function runningInBackgroundIn(Builder $query, string $runId): void
    {
        $query->runningInBackground()->where('run_id', $runId);
    }

    /**
     * Reads each process with its run and the run whose machine it works on.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withMachineRuns(Builder $query): void
    {
        $query->with('run.hostRun');
    }

    /**
     * Limits the processes to the running one of the tool call whose end is requested.
     *
     * @param  Builder<self>  $query
     * @param  string  $toolCallId
     */
    #[Scope]
    protected function stoppingInCall(Builder $query, string $toolCallId): void
    {
        $query->runningInBackground()->whereNotNull('stop_requested_at')->where('tool_call_id', $toolCallId);
    }

    /**
     * Limits the processes to the one of the tool call that was stopped, or whose end is requested.
     *
     * @param  Builder<self>  $query
     * @param  string  $toolCallId
     */
    #[Scope]
    protected function stoppingOrStoppedInCall(Builder $query, string $toolCallId): void
    {
        $query->where('tool_call_id', $toolCallId)->where(
            static fn (Builder $stopped): Builder => $stopped->whereNotNull('stop_requested_at')
                ->orWhere('status', ProcessStatus::Stopped),
        );
    }

    /**
     * Limits the processes to those an agent started with the tool for it, or the journal itself, and not the shell
     * commands of an agent, also when its driver moved them to the background.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function startedByTool(Builder $query): void
    {
        $query->whereIn('source', ProcessSource::IN_LINE);
    }

    /**
     * Limits the processes to those that run beside the work of their agent.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inBackground(Builder $query): void
    {
        $query->where('source', '!=', ProcessSource::Shell);
    }

    /**
     * Limits the processes to those an agent started in the background that still run.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function runningInBackground(Builder $query): void
    {
        $query->inBackground()->where('status', ProcessStatus::Running);
    }

    /**
     * Limits the processes to those of the actor that run or wait in the line, each with its run: first those that wait.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function pendingWithRunsOf(Builder $query, string $actorId): void
    {
        $query->forActor($actorId)->pendingInBackground()
            ->with('run')
            ->oldest('status')
            ->oldest('id');
    }

    /**
     * Limits the processes to those whose start has not been recorded.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function awaitingStart(Builder $query): void
    {
        $query->whereNull('started_at');
    }

    /**
     * Limits the processes to those that started after the time or are about to start.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $time
     */
    #[Scope]
    protected function startedSince(Builder $query, CarbonInterface $time): void
    {
        $query->where(static function (Builder $starting) use ($time): void {
            $starting->whereNull('started_at')->orWhere('started_at', '>', $time);
        });
    }

    /**
     * Limits the processes to those last changed before the cutoff.
     *
     * @param  Builder<self>  $query
     * @param  Carbon  $since
     */
    #[Scope]
    protected function unchangedSince(Builder $query, Carbon $since): void
    {
        $query->where('updated_at', '<', $since);
    }

    /**
     * Gives the processes in id order, starting after the given id.
     *
     * @param  Builder<self>  $query
     * @param  string  $id
     */
    #[Scope]
    protected function inIdOrderAfter(Builder $query, string $id): void
    {
        $query->where('id', '>', $id)->oldest('id');
    }

    /**
     * Limits the processes to those that hold a place in the line: the running ones that waited in it, except those that
     * start at once and one that could not be stopped. A shell command its driver moved to the background started at once
     * too, so it holds none.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function usingQueueSlot(Builder $query): void
    {
        $query->runningInBackground()
            ->startedByTool()
            ->whereNull('stop_failed_at')
            ->whereNotIn('type', ProcessType::startingAtOnce())
            ->where('is_external', false)
            ->besideTheAgent();
    }

    /**
     * Limits results to a single execution host, with the original queue for work without a host id.
     *
     * @param  Builder<self>  $query
     * @param  Option<string>  $host
     */
    #[Scope]
    protected function onExecutionHost(Builder $query, Option $host = new None()): void
    {
        $query->besideTheAgent();

        foreach ($host as $id) {
            $query->where('execution_host', $id);

            return;
        }

        $query->whereNull('execution_host');
    }

    /**
     * Limits the processes to the run's command still running in the background that the driver's tool call ran.
     *
     * @param  Builder<self>  $query
     * @param  string  $runId
     * @param  string  $driverCallId
     */
    #[Scope]
    protected function movedToBackgroundBy(Builder $query, string $runId, string $driverCallId): void
    {
        $query->runningInBackground()->forDriverCalls($runId, [$driverCallId]);
    }

    /**
     * Limits the processes to the shell commands of the run, and of the native children in it, that their driver moved
     * to the background and that still run.
     *
     * @param  Builder<self>  $query
     * @param  string  $runId
     */
    #[Scope]
    protected function movedToBackgroundIn(Builder $query, string $runId): void
    {
        $query->inHostRun($runId)->runningInBackground()->where('source', ProcessSource::Moved);
    }

    /**
     * Limits the processes to those of the run's tool calls with one of the driver's ids.
     *
     * @param  Builder<self>  $query
     * @param  string  $runId
     * @param  list<string>  $driverCallIds
     */
    #[Scope]
    protected function forDriverCalls(Builder $query, string $runId, array $driverCallIds): void
    {
        $requests = DriverRunHookCall::queryUnder(DriverRun::query()->whereKey($runId))
            ->whereIn('driver_call_id', $driverCallIds)
            ->select('id');

        $query->where('run_id', $runId)->whereIn('tool_call_id', $requests);
    }

    /**
     * Limits the processes to the run's command still running in the background that its driver gave the id as it moved
     * it there.
     *
     * @param  Builder<self>  $query
     * @param  string  $runId
     * @param  string  $backgroundId
     */
    #[Scope]
    protected function movedToBackgroundAs(Builder $query, string $runId, string $backgroundId): void
    {
        $calls = DriverRunHookCall::queryUnder(DriverRun::query()->whereKey($runId));

        $moves = $calls->clone()
            ->toolFinishesNewestFirst()
            ->forToolTypes([ToolType::Shell])
            ->mentioning($backgroundId)
            ->reorder()
            ->select('driver_call_id');

        $requests = $calls->whereIn('driver_call_id', $moves)->select('id');

        $query->runningInBackground()->where('run_id', $runId)->whereIn('tool_call_id', $requests);
    }

    /**
     * Limits the processes to the run's shell calls that still run in the foreground.
     *
     * @param  Builder<self>  $query
     * @param  string  $runId
     */
    #[Scope]
    protected function runningInForegroundOf(Builder $query, string $runId): void
    {
        $query->where('source', ProcessSource::Shell)->where('run_id', $runId)->where('status', ProcessStatus::Running);
    }

    /**
     * Limits the processes to those whose start the terminal reported, or that ended.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function reportedStarted(Builder $query): void
    {
        $query->where(static fn (Builder $reported): Builder => $reported->whereNotNull('started_at')
            ->orWhereIn('status', [ProcessStatus::Finished, ProcessStatus::Stopped]));
    }

    /**
     * Limits the processes to the running background processes of the run and of the native children in it that began
     * before the moment and are not among the ones still alive on its machine. A command its driver moved there is
     * never among them.
     *
     * @param  Builder<self>  $query
     * @param  string  $runId
     * @param  list<string>  $liveIds
     * @param  Carbon  $before
     */
    #[Scope]
    protected function runningUnseenBy(Builder $query, string $runId, array $liveIds, Carbon $before): void
    {
        $query->inHostRun($runId)->runningInBackground()
            ->startedByTool()
            ->besideTheAgent()
            ->whereNotIn('id', $liveIds)
            ->where(static fn (Builder $unseen): Builder => $unseen
                ->whereRaw('coalesce(started_at, created_at) <= ?', [$before])
                ->orWhereNotNull('stop_requested_at'));
    }

    /**
     * Limits the processes to the running background processes of the runs, and of the native children in them, that
     * began before the moment.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $hostRunIds
     * @param  Carbon  $before
     */
    #[Scope]
    protected function runningBefore(Builder $query, array $hostRunIds, Carbon $before): void
    {
        $runs = DriverRun::query()->whereIn('id', $hostRunIds)->orWhereIn('host_run_id', $hostRunIds)->select('id');

        $query->runningInBackground()->whereIn('run_id', $runs)
            ->whereRaw('coalesce(started_at, created_at) <= ?', [$before]);
    }

    /**
     * Limits the processes to those that wait for the new container of their agent.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function awaitingContainer(Builder $query): void
    {
        $query->where('status', ProcessStatus::Queued)->whereNotNull('replaced_at');
    }

    /**
     * Limits the processes to those waiting for a running slot.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function queuedInBackground(Builder $query): void
    {
        $query->where('status', ProcessStatus::Queued)->whereNull('replaced_at');
    }

    /**
     * Limits the processes to those without a place of their own, which run beside their agent.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function besideTheAgent(Builder $query): void
    {
        $query->whereNull('place');
    }

    /**
     * Limits the processes to those that wait in the line of a place.
     *
     * @param  Builder<self>  $query
     * @param  string  $line
     */
    #[Scope]
    protected function inPlaceLine(Builder $query, string $line): void
    {
        $query->where('place_line', $line);
    }

    /**
     * Limits the processes to those that joined the line before the order number.
     *
     * @param  Builder<self>  $query
     * @param  int  $order
     */
    #[Scope]
    protected function queuedBefore(Builder $query, int $order): void
    {
        $query->where('queue_order', '<', $order);
    }

    /**
     * Limits the processes to those that take a place on a machine of the place now.
     *
     * @param  Builder<self>  $query
     * @param  string  $key
     */
    #[Scope]
    protected function takingPlaceOf(Builder $query, string $key): void
    {
        $query->runningInBackground()->where('place', $key)->whereNull('stop_failed_at');
    }

    /**
     * Limits the processes to those that wait for the machine and can be given to it, as their files are stored.
     *
     * @param  Builder<self>  $query
     * @param  string  $key
     * @param  string  $machineId
     */
    #[Scope]
    protected function readyForMachine(Builder $query, string $key, string $machineId): void
    {
        $query->queuedInBackground()->where('place', $key)->where('execution_host', $machineId)
            ->whereNotNull('files_fixed_at');
    }

    /**
     * Limits the processes to the earlier runs of the command by the same actor, the newest first.
     *
     * @param  Builder<self>  $query
     * @param  string  $repeatKey
     * @param  Process  $process
     */
    #[Scope]
    protected function earlierRunsOf(Builder $query, string $repeatKey, self $process): void
    {
        $query->where('repeat_key', $repeatKey)->where('actor_id', $process->actor_id)
            ->where('id', '<', $process->id)->latest('id');
    }

    /**
     * Limits the processes to those their agent called short.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function short(Builder $query): void
    {
        $query->where('is_short', true);
    }

    /**
     * Limits the processes to those the process waits for in the line: the short ones for a short one, else all.
     *
     * @param  Builder<self>  $query
     * @param  Process  $process
     */
    #[Scope]
    protected function aheadOf(Builder $query, self $process): void
    {
        $query->where('queue_order', '<', $process->queue_order);

        if ($process->is_short) {
            $query->short();
        }
    }

    /**
     * Limits the processes to those that need no place in the line: the types that start at once, and one whose work runs
     * on another machine.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function startingAtOnce(Builder $query): void
    {
        $query->where(static fn (Builder $processes): Builder => $processes
            ->whereIn('type', ProcessType::startingAtOnce())
            ->orWhere('is_external', true));
    }

    /**
     * Gives the oldest waiting process of each agent or native child in the order of the line, each with its run.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inLineWithRuns(Builder $query): void
    {
        $firstPerAgent = self::query()->queuedInBackground()->inRuns()
            ->selectRaw("distinct on (actor_id, coalesce(native_key, '')) id")
            ->orderBy('actor_id')
            ->orderByRaw("coalesce(native_key, '')")
            ->oldest('queue_order')
            ->oldest('id')
            ->toBase();

        $query->whereIn('id', $firstPerAgent)
            ->select(['id', 'actor_id', 'run_id', 'native_key', 'work_subject', 'journal_work', 'created_at'])
            ->with('run:id,subject')
            ->oldest('queue_order')
            ->oldest('id');
    }

    /**
     * Limits the processes to background work that can still run.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function pendingInBackground(Builder $query): void
    {
        $query->inBackground()->whereIn('status', ProcessStatus::pending());
    }

    /**
     * Limits the processes to those running or queued in one of the folders.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $folders
     */
    #[Scope]
    protected function runningInFolders(Builder $query, array $folders): void
    {
        $query->whereIn('working_folder', $folders)->whereIn('status', ProcessStatus::pending());
    }

    /**
     * Limits the processes to those an agent started in the background in a run for the subject.
     *
     * @param  Builder<self>  $query
     * @param  string  $subject
     */
    #[Scope]
    protected function inBackgroundOf(Builder $query, string $subject): void
    {
        $query->inBackground()->inRunsFor($subject);
    }

    /**
     * Limits the processes to those of the runs for the subject, and the work of the journal shown with it.
     *
     * @param  Builder<self>  $query
     * @param  string  $subject
     */
    #[Scope]
    protected function inRunsFor(Builder $query, string $subject): void
    {
        $query->where('work_subject', $subject);
    }

    /**
     * Limits the processes to those of every run in the period of work.
     *
     * @param  Builder<self>  $query
     * @param  string  $workScopeId
     */
    #[Scope]
    protected function inWorkScope(Builder $query, string $workScopeId): void
    {
        $query->whereExists(
            static fn (Query\Builder $runs) => $runs->from('driver_runs')
                ->whereColumn('driver_runs.id', 'processes.run_id')
                ->where('driver_runs.work_scope_id', $workScopeId),
        );
    }

    /**
     * Limits the processes to those of the run and of the native children its driver started.
     *
     * @param  Builder<self>  $query
     * @param  string  $runId
     */
    #[Scope]
    protected function inHostRun(Builder $query, string $runId): void
    {
        $query->whereIn('run_id', DriverRun::query()->inHostRun($runId)->select('id'));
    }

    /**
     * Limits the processes to those that run in the container or at the terminal of the actor: its own, and those of
     * the native children its driver started.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function onMachineOf(Builder $query, string $actorId): void
    {
        $runs = DriverRun::query()->forActorId($actorId)->select('id');

        $native = DriverRun::query()->select('id');

        FoundByAny::keepWithin($native, 'host_run_id', $runs->toBase());

        $query->where(self::ofActorOrNative(?, $actorId, $native));
    }

    /**
     * Orders the processes by when they started, the newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('id');
    }

    /**
     * Limits the processes to the running ones with one of the ids or numbers of which a review was requested.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     * @param  list<int>  $numbers
     */
    #[Scope]
    protected function underReviewNamedBy(Builder $query, array $ids, array $numbers): void
    {
        $query->where('status', ProcessStatus::Running)->whereNotNull('asked_at');
        $query->where(static fn (Builder $named): Builder => $named->whereIn('id', $ids)->orWhereIn('number', $numbers));
    }

    /**
     * Limits the processes to the actor's.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function forActor(Builder $query, string $actorId): void
    {
        $query->where('actor_id', $actorId);
    }

    /**
     * Limits the processes to those of the run, started by its actor.
     *
     * @param  Builder<self>  $query
     * @param  string  $runId
     * @param  string  $actorId
     */
    #[Scope]
    protected function forRun(Builder $query, string $runId, string $actorId): void
    {
        $query->forActor($actorId)->where('run_id', $runId);
    }

    /**
     * Limits the processes to those of the tool call in the run, or in that of a native child its driver started.
     *
     * @param  Builder<self>  $query
     * @param  string  $runId
     * @param  string  $toolCallId
     */
    #[Scope]
    protected function withToolCall(Builder $query, string $runId, string $toolCallId): void
    {
        $query->inHostRun($runId)->where('tool_call_id', $toolCallId);
    }

    /**
     * Narrows the processes to those of the actor and those of the native runs it hosts.
     *
     * @param  Builder<self>  $found
     * @param  string  $actorId
     * @param  Builder<DriverRun>  $native
     */
    private static function ofActorOrNative(Builder $found, string $actorId, Builder $native): void
    {
        $found->where('actor_id', $actorId)->orWhere(self::ofRuns(?, $native));
    }

    /**
     * Narrows the processes to those of the runs.
     *
     * @param  Builder<self>  $inNative
     * @param  Builder<DriverRun>  $native
     */
    private static function ofRuns(Builder $inNative, Builder $native): void
    {
        FoundByAny::keepWithin($inNative, 'run_id', $native->toBase());
    }
}
