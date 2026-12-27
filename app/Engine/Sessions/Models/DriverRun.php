<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Casts\DriverCast;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\Dto\HookToolUse;
use App\Engine\Drivers\Enums\BusyPeriod;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\RunLifetime;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalPrompt;
use App\Engine\Drivers\Subagents\NativeSubagentIdentity;
use App\Engine\Drivers\Subagents\NativeSubagentSighting;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Engine\Sessions\Data\ToolRefusalData;
use App\Engine\Sessions\Dto\CreateDriverRunData;
use App\Engine\Sessions\Dto\CreateDriverRunFileChangeData;
use App\Engine\Sessions\Dto\CreateDriverRunHookCallData;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Engine\Sessions\Dto\ObservedHookCall;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\DriverRunCutOff;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\Sessions\Events\FileChangesRecorded;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Sessions\Exceptions\DriverRunRefused;
use App\Engine\Sessions\Models\Concerns\Api\DriverRunRelationApi;
use App\Engine\Sessions\Resources\DriverRunResource;
use App\Engine\Sessions\RunFiles;
use App\Engine\Sessions\Subagents\RunSubagents;
use App\Engine\Sessions\ToolCallMatcher;
use App\Engine\States\Enums\HookType;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * One start of an actor's driver, named by the token its hooks call with: the engine's own root.
 *
 * @implements ApiRecordProvider<DriverRunResource>
 *
 * @property string $id
 * @property string $actor_id
 * @property string $subject
 * @property string $token_hash
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property bool $is_ended
 * @property class-string<Driver> $driver
 * @property DriverRunType $type
 * @property ClearableOption<string> $working_folder
 * @property bool $is_stop_requested
 * @property ClearableOption<DriverImageData> $driver_image
 * @property ClearableOption<string> $current_turn_id
 * @property ClearableOption<int> $context_percent
 * @property ClearableOption<string> $folder_key
 * @property ClearableOption<string> $reused_token_hash
 * @property ClearableOption<string> $work_scope_id
 * @property ClearableOption<string> $host_run_id
 * @property ClearableOption<string> $native_key
 * @property int $times_cut_off
 * @property bool $is_to_go_on
 * @property bool $is_in_turn
 * @property list<string> $added_subjects
 * @property ClearableOption<int> $context_window
 * @property-read Collection<int, DriverRunHookCall> $awaitingNativeRequests
 * @property-read int|null $awaiting_native_requests_count
 * @property-read Collection<int, DriverRunFileChange> $fileChanges
 * @property-read int|null $file_changes_count
 * @property-read Collection<int, DriverRunFileChange> $fileChangesInOrder
 * @property-read int|null $file_changes_in_order_count
 * @property-read Collection<int, DriverRunHookCall> $hookCalls
 * @property-read int|null $hook_calls_count
 * @property-read DriverRun|null $hostRun
 * @property-read Collection<int, DriverRunHookCall> $newestHookCalls
 * @property-read int|null $newest_hook_calls_count
 * @property-read Collection<int, DriverRunHookCall> $newestTurnBounds
 * @property-read int|null $newest_turn_bounds_count
 * @property-read Collection<int, DriverRun> $observedRuns
 * @property-read int|null $observed_runs_count
 * @property-read Collection<int, DriverRunHookCall> $refusedStops
 * @property-read int|null $refused_stops_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> active()
 * @method static \App\Engine\Domains\ModelQuery<static> changedSince(\Carbon\CarbonInterface $since)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActors(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forOrigin(string $actorId, string $subject)
 * @method static \App\Engine\Domains\ModelQuery<static> forShellCall(string $callId)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingContext()
 * @method static \App\Engine\Domains\ModelQuery<static> inFolders(list<string> $folders)
 * @method static \App\Engine\Domains\ModelQuery<static> inHostRun(string $hostRunId)
 * @method static \App\Engine\Domains\ModelQuery<static> inTerminalSince(\Carbon\CarbonInterface $since)
 * @method static \App\Engine\Domains\ModelQuery<static> inTurn()
 * @method static \App\Engine\Domains\ModelQuery<static> inWorkScope(string $workScopeId)
 * @method static \App\Engine\Domains\ModelQuery<static> issuedToken(string $token)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> newestOfActors(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newestOfEach(list<string> $actorIds, list<string> $subjects)
 * @method static \App\Engine\Domains\ModelQuery<static> notEnded()
 * @method static \App\Engine\Domains\ModelQuery<static> notStopRequested()
 * @method static \App\Engine\Domains\ModelQuery<static> observedQuietSince(\Carbon\CarbonInterface $since)
 * @method static \App\Engine\Domains\ModelQuery<static> onImages(list<string> $digests)
 * @method static \App\Engine\Domains\ModelQuery<static> openBetween(\Carbon\CarbonInterface $start, \Carbon\CarbonInterface $end)
 * @method static \App\Engine\Domains\ModelQuery<static> openOfActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> openOfNative(string $nativeKey)
 * @method static \App\Engine\Domains\ModelQuery<static> openTurnsStartedBefore(\Carbon\CarbonInterface $started)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> reportingContext()
 * @method static \App\Engine\Domains\ModelQuery<static> reportingContextWindow()
 * @method static \App\Engine\Domains\ModelQuery<static> toGoOn()
 * @method static \App\Engine\Domains\ModelQuery<static> usingTool()
 * @method static \App\Engine\Domains\ModelQuery<static> withActivity()
 * @method static \App\Engine\Domains\ModelQuery<static> withHookCall(string $hookCallId)
 * @method static \App\Engine\Domains\ModelQuery<static> withSubject(string $subject)
 * @method static \App\Engine\Domains\ModelQuery<static> withSubjects(list<string> $subjects)
 * @method static \App\Engine\Domains\ModelQuery<static> withToken(string $token)
 * @method static \App\Engine\Domains\ModelQuery<static> working()
 *
 * @mixin \Eloquent
 */
#[Table('driver_runs')]
final class DriverRun extends RootModel implements ApiRecordProvider
{
    use BelongsToOneActor;
    use DriverRunRelationApi;

    /**
     * The most requests, and the most finishes, read of one tool call id: two show a reused id against a single one.
     */
    private const int DRIVER_CALL_LIMIT = 2;

    /**
     * The columns of a hook call that say what it was and when, without its payload.
     */
    private const array CALL_FACTS = ['id', 'driver_run_id', 'number', 'event', 'refusal', 'turn_id', 'created_at'];

    /**
     * The hook calls that show a turn of a terminal that runs already, whose prompt the journal never saw.
     *
     * @var list<HookType>
     */
    private const array TURN_EVENTS = [
        HookType::PromptSubmitted,
        HookType::ToolRequested,
        HookType::ToolFinished,
        HookType::NativeStarted,
        HookType::NativeStopped,
    ];

    /**
     * The tools that do work, so what an agent closes with after one is worth reading.
     */
    private const array WORK_TYPES = [ToolType::Write, ToolType::Shell, ToolType::Agent, ToolType::Other];

    /**
     * After how many turns in a row that were cut off the agent waits for its user.
     */
    private const int MOST_CUT_OFFS = 3;

    protected $attributes = [
        'is_ended' => false,
        'is_stop_requested' => false,
        'is_in_turn' => false,
        'times_cut_off' => 0,
        'is_to_go_on' => false,
        'added_subjects' => '[]',
    ];

    /**
     * How the engine follows the run: the run it stands under, its cut-off turns and the size of its context are internal to
     * the engine.
     *
     * @var list<string>
     */
    protected $hidden = ['native_key', 'times_cut_off', 'is_to_go_on'];

    /**
     * @column driver_image \App\Engine\Options\ClearableOption<\App\Engine\Drivers\Data\DriverImageData>
     * @column driver class-string<\App\Engine\Drivers\Contracts\Driver>
     * @column context_percent \App\Engine\Options\ClearableOption<int>
     * @column context_window \App\Engine\Options\ClearableOption<int>
     * @column added_subjects list<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'driver_image' => ClearableOption::asCast(DriverImageData::class),
            'type' => DriverRunType::class,
            'driver' => DriverCast::class,
            'is_ended' => 'boolean',
            'is_stop_requested' => 'boolean',
            'is_in_turn' => 'boolean',
            'times_cut_off' => 'integer',
            'is_to_go_on' => 'boolean',
            'added_subjects' => 'array',
            'reused_token_hash' => ClearableOption::class,
            'current_turn_id' => ClearableOption::class,
            'working_folder' => ClearableOption::class,
            'folder_key' => ClearableOption::class,
            'work_scope_id' => ClearableOption::class,
            'host_run_id' => ClearableOption::class,
            'native_key' => ClearableOption::class,
            'context_percent' => ClearableOption::class,
            'context_window' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Creates the driver run on the driver with the hash of its token, in the period of work it belongs to for good.
     *
     * @param  Actor  $actor
     * @param  WorkScope  $scope
     * @param  CreateDriverRunData  $data
     * @return self
     */
    public static function create(Actor $actor, WorkScope $scope, CreateDriverRunData $data): self
    {
        $run = new self();

        $run->setActor($actor);

        $run->work_scope_id = new Some($scope->id);

        $run->fillFromData($data);

        // A headless run is one turn, from its start to its end.
        $run->is_in_turn = $run->type->isNot(DriverRunType::Terminal);

        $run->save();

        $run->raise(new DriverRunStarted($run->id, $run->actor_id, $run->subject, $run->type, $run->working_folder));

        return $run;
    }

    /**
     * Opens the run of a native agent. No token names it: its calls come in through the host run.
     *
     * @param  Actor  $actor
     * @param  WorkScope  $scope
     * @param  DriverRun  $host
     * @param  string  $subject
     * @param  string  $nativeKey
     * @return self
     */
    public static function openObserved(
        Actor $actor,
        WorkScope $scope,
        self $host,
        string $subject,
        string $nativeKey,
    ): self {
        $run = new self();

        $run->setActor($actor);

        $run->work_scope_id = new Some($scope->id);
        $run->host_run_id = new Some($host->id);
        $run->native_key = new Some($nativeKey);
        $run->subject = $subject;
        $run->added_subjects = $host->added_subjects;
        $run->token_hash = self::hashOf(Str::random(64));
        $run->driver = $host->driver;
        $run->type = DriverRunType::Observed;
        $run->is_in_turn = true;
        $run->working_folder = $host->working_folder;

        $run->save();

        $run->raise(new DriverRunStarted($run->id, $run->actor_id, $run->subject, $run->type, $run->working_folder));

        return $run;
    }

    // ----------[ Mutations ]----------

    /**
     * Records the files the run's file watcher found changed, by the native child that changed them when it is known.
     *
     * @param  RecordFileChangesData  $data
     * @param  Option<string>  $nativeKey
     */
    public function recordFileChanges(RecordFileChangesData $data, Option $nativeKey = new None()): void
    {
        if ($data->changes === []) {
            return;
        }

        foreach ($data->changes as $change) {
            $this->createFileChange(CreateDriverRunFileChangeData::of($change, $nativeKey));
        }

        $this->raise(new FileChangesRecorded(
            $this->id,
            $this->actor_id,
            $this->subject,
            $this->machineRun()->actor_id,
        ));
    }

    /**
     * Records one hook call of the run, after the ones it has, and links the native child it shows to the tool call that
     * started it. It keeps whether a turn runs and the context fill the call reports, and lets a terminal's next prompt
     * undo a stop of the turn before, unless a newer call was recorded first.
     */
    public function listen(ObservedHookCall $observed): DriverRunHookCall
    {
        $call = $observed->call;
        $observedInRun = $observed->ofRunThat(wasStopped: $this->is_stop_requested);
        $isLate = $this->isBeforeNewest($call);
        $turnId = $this->turnIdFor($call, $isLate);
        $nativeKey = $this->hooks()->callingNativeOf($call->payload)->map($this->nativeKeyOf(...));

        if (! $isLate) {
            $this->current_turn_id = Some::create($turnId)->filterNot($observed->endsTurn(...));
            $this->is_stop_requested = $this->is_stop_requested && ! $this->isNewTerminalTurn($call);
            $this->added_subjects = $this->isPromptOfUser($call) ? [] : $this->added_subjects;
            $this->is_in_turn = $this->isInTurnAfter($observed);

            // What a native child reports is about its own context, never about that of the agent.
            if ($nativeKey->isEmpty()) {
                $this->context_percent = $this->contextPercentAfter($call);
                $this->context_window = $this->contextWindowAfter($call);
                $this->working_folder = $this->working_folder->orElse($this->reportedFolderOf($call));
            }

            $this->save();
        }

        $hookCall = $this->createHookCall(
            $observedInRun,
            CreateDriverRunHookCallData::of($observed, $turnId, $nativeKey),
        );

        $this->linkStartedNative($call);
        $this->linkDispatchedNative($hookCall, $call);

        $this->recordReportedToolFailures($call);

        $this->endStoppedNative($observed);

        return $hookCall;
    }

    /**
     * Ends the run: its token stops working, and its hook calls stay for what the agent did to be read. A context fill
     * the driver reported replaces the one its hook calls gave.
     *
     * @param  Option<int>  $contextPercent
     * @return void
     */
    public function end(Option $contextPercent = new None()): void
    {
        if ($this->is_ended) {
            return;
        }

        $this->is_ended = true;
        $this->is_in_turn = false;
        $this->context_percent = $contextPercent->orElse($this->context_percent);

        $this->save();

        $this->raise(new DriverRunEnded($this->id, $this->actor_id, $this->subject));

        $this->observedRuns()->notEnded()->get()->each(static fn (self $run) => $run->end());
    }

    /**
     * Ends the run in the middle of its turn, whose agent goes on by itself unless this happened too often in a row. A
     * turn that somebody stopped, or that the driver ended already, just ends.
     *
     * @param  Option<int>  $contextPercent
     * @return void
     */
    public function cutOff(Option $contextPercent = new None()): void
    {
        if (! $this->isActive() || $this->hasDriverStopped()) {
            $this->end($contextPercent);

            return;
        }

        $this->times_cut_off = $this->timesCutOffBefore() + 1;
        $this->is_to_go_on = $this->times_cut_off < self::MOST_CUT_OFFS;

        $this->end($contextPercent);

        $this->raise(new DriverRunCutOff($this->id, $this->actor_id, $this->subject, $this->is_to_go_on));
    }

    /**
     * Has nothing go on with the run any more, as its agent works again or cannot.
     */
    public function leaveCutOff(): void
    {
        $this->is_to_go_on = false;

        $this->save();
    }

    /**
     * Has the turn count only for what the run works for.
     */
    public function forgetSubjects(): void
    {
        $this->added_subjects = [];

        $this->save();
    }

    /**
     * Has the turn count for one more subject, whose message the agent was given; a next turn starts without it.
     */
    public function addSubject(string $subject): void
    {
        if (in_array($subject, $this->subjects(), strict: true)) {
            return;
        }

        $this->added_subjects = [...$this->added_subjects, $subject];

        $this->save();
    }

    /**
     * Has the run answer to the token of the earlier run whose driver it goes on in, as well as to its own.
     */
    public function reuseToken(string $tokenHash): void
    {
        $this->assertOpen();

        $this->reused_token_hash = new Some($tokenHash);

        $this->save();
    }

    /**
     * Requests that the run's driver stop its turn; a run that has ended has no turn to stop. A terminal run keeps its
     * driver and its subject: its turn ends here, and its next prompt starts the next one. A stop of a turn that is
     * over is refused.
     *
     * @param  Option<string>  $turnId  the turn to stop; none for the one in hand
     */
    public function requestStop(Option $turnId = new None()): void
    {
        $this->assertOpen();
        $this->assertWorksOn($turnId);

        // A second stop of one turn finds none in hand any more in a terminal.
        $stoppedTurnId = $this->current_turn_id->orElse($this->newestHookCallTurnId());

        $isTerminal = $this->type->is(DriverRunType::Terminal);
        $endedTurnId = $this->current_turn_id->filter(static fn (): bool => $isTerminal);

        $this->is_stop_requested = true;
        $this->is_in_turn = $this->is_in_turn && ! $isTerminal;
        $this->current_turn_id = $this->current_turn_id->filter(static fn (): bool => $endedTurnId->isEmpty());

        $this->save();

        $this->raise(new DriverRunStopRequested($this->id, $this->actor_id, $this->subject, $stoppedTurnId));
    }

    /**
     * Writes the journal tool's refusal on the run's newest request of that tool that has none yet; nothing when the
     * run holds no such request.
     */
    public function recordToolRefusal(ToolRefusalData $data): void
    {
        foreach ($this->firstUnrefusedRequestsOfJournalTool($data->toolName) as $request) {
            $request->refuse($data);
        }
    }

    // ----------[ Relations ]----------

    /**
     * The files the run changed, as its file watcher reported them.
     *
     * @return HasMany<DriverRunFileChange, $this>
     */
    public function fileChanges(): HasMany
    {
        return $this->hasMany(DriverRunFileChange::class, 'driver_run_id');
    }

    /**
     * The files the run changed, in the order they were recorded.
     *
     * @return HasMany<DriverRunFileChange, $this>
     */
    public function fileChangesInOrder(): HasMany
    {
        return $this->fileChanges()->oldestFirst();
    }

    /**
     * The newest files the agent of the run changed itself, without what its native children changed, at most the limit,
     * the newest first.
     *
     * @param  int  $limit
     * @return HasMany<DriverRunFileChange, $this>
     */
    public function newestFileChangesByAgent(int $limit): HasMany
    {
        return $this->fileChanges()->byAgentItself()->newestFirst()->limit($limit);
    }

    /**
     * The hook calls the run's driver made.
     *
     * @return HasMany<DriverRunHookCall, $this>
     */
    public function hookCalls(): HasMany
    {
        return $this->hasMany(DriverRunHookCall::class, 'driver_run_id');
    }

    /**
     * The hook calls recorded after the one with the number, in their order.
     *
     * @param  int  $number
     * @return HasMany<DriverRunHookCall, $this>
     */
    public function hookCallsAfter(int $number): HasMany
    {
        return $this->hookCalls()->after($number);
    }

    /**
     * The hook calls of the run, the newest first.
     *
     * @return HasMany<DriverRunHookCall, $this>
     */
    public function newestHookCalls(): HasMany
    {
        return $this->hookCalls()->newestNumberFirst();
    }

    /**
     * The prompts and stops of the run, the newest first: the newest says whether a turn runs.
     *
     * @return HasMany<DriverRunHookCall, $this>
     */
    public function newestTurnBounds(): HasMany
    {
        return $this->hookCalls()->turnBounds()->newestNumberFirst();
    }

    /**
     * The newest requests for a tool of these types, at most the limit, the newest first.
     *
     * @param  list<ToolType>  $types
     * @param  int  $limit
     * @return HasMany<DriverRunHookCall, $this>
     */
    public function newestToolRequests(array $types, int $limit): HasMany
    {
        return $this->hookCalls()->toolRequestsNewestFirst()->forToolTypes($types)->limit($limit);
    }

    /**
     * The run's requests of the journal tool that no refusal was written on yet, the newest first.
     *
     * @param  string  $toolName
     * @return HasMany<DriverRunHookCall, $this>
     */
    public function unrefusedRequestsOfJournalTool(string $toolName): HasMany
    {
        return $this->hookCalls()->toolRequestsNewestFirst()->forJournalTool($toolName)->unrefused();
    }

    /**
     * The requests and finishes of the tool calls the driver gave one of the ids.
     *
     * @param  list<string>  $callIds
     * @return HasMany<DriverRunHookCall, $this>
     */
    public function toolCallsWithDriverIds(array $callIds): HasMany
    {
        return $this->hookCalls()->withDriverCallIds($callIds)->toolRequestsAndFinishes();
    }

    /**
     * The newest requests of the tool whose call the driver gave the id, at most two: enough to show one from several.
     *
     * @param  string  $toolName
     * @param  string  $callId
     * @return HasMany<DriverRunHookCall, $this>
     */
    public function requestsOfDriverCall(string $toolName, string $callId): HasMany
    {
        return $this->hookCalls()
            ->withDriverCall($toolName, $callId)
            ->toolRequestsNewestFirst()
            ->limit(self::DRIVER_CALL_LIMIT);
    }

    /**
     * The newest finishes of the tool whose call the driver gave the id, at most two: enough to show one from several.
     *
     * @param  string  $toolName
     * @param  string  $callId
     * @return HasMany<DriverRunHookCall, $this>
     */
    public function finishesOfDriverCall(string $toolName, string $callId): HasMany
    {
        return $this->hookCalls()
            ->withDriverCall($toolName, $callId)
            ->toolFinishesNewestFirst()
            ->limit(self::DRIVER_CALL_LIMIT);
    }

    /**
     * The requests whose tool started the native child.
     *
     * @param  string  $key
     * @return HasMany<DriverRunHookCall, $this>
     */
    public function nativeDispatches(string $key): HasMany
    {
        return $this->hookCalls()->dispatchingNatives([$key]);
    }

    /**
     * The requests to start a native child that is not known yet, the oldest first.
     *
     * @return HasMany<DriverRunHookCall, $this>
     */
    public function awaitingNativeRequests(): HasMany
    {
        return $this->hookCalls()->awaitingNative();
    }

    /**
     * The stops the journal refused, in their order.
     *
     * @return HasMany<DriverRunHookCall, $this>
     */
    public function refusedStops(): HasMany
    {
        return $this->hookCalls()->refusedStops();
    }

    /**
     * The run whose driver started the native agent of this run itself, and brings its calls; none for any other run.
     *
     * @return BelongsTo<self, $this>
     */
    public function hostRun(): BelongsTo
    {
        return $this->belongsTo(self::class, 'host_run_id');
    }

    /**
     * The runs of its native agents.
     *
     * @return HasMany<self, $this>
     */
    public function observedRuns(): HasMany
    {
        return $this->hasMany(self::class, 'host_run_id');
    }

    // ----------[ Predicates ]----------

    /**
     * Whether a request of this turn to start a native child waits for one to start.
     */
    public function hasLaunchWaiting(): bool
    {
        return $this->awaitingNativeRequests()->whereIn('turn_id', [...$this->turnInHand()])->exists();
    }

    /**
     * Whether a native agent works now, so not every call is the agent's own.
     */
    public function hasNativeAtWork(): bool
    {
        return $this->observedRuns()->notEnded()->exists() || RunSubagents::of($this)->runningIds() !== [];
    }

    /**
     * Whether something the run's driver started itself, such as a monitor, went on when its last turn stopped. What ends
     * meanwhile starts a new turn, so this holds for as long as the agent rests.
     */
    public function hasTaskAtWork(): bool
    {
        return $this->hookCalls()->turnBounds()->newestFirst()->option()
            ->filter(fn (DriverRunHookCall $call): bool => $this->hooks()->runsBesideTurn($call->payload))
            ->isDefined();
    }

    /**
     * Whether the run was read with its activity.
     */
    public function isActivityRead(): bool
    {
        return $this->hasAttribute('newest_call_at');
    }

    /**
     * Whether the run is that of a native agent.
     */
    public function isObserved(): bool
    {
        return $this->type->is(DriverRunType::Observed);
    }

    /**
     * Whether the run's agent works in a container: a turn on a driver that runs there, or a native agent of one. A run
     * in a terminal of the user's machine works there, also one on a driver that runs headless.
     */
    public function worksInAgentContainer(): bool
    {
        return $this->machineRun()->type->is(DriverRunType::Turn) && $this->driver::worksInAgentContainer();
    }

    /**
     * Whether the run has not ended and nobody requested it to stop.
     */
    public function isActive(): bool
    {
        return ! $this->is_ended && ! $this->is_stop_requested;
    }

    /**
     * Whether a turn runs now: a headless run until it ends, and a terminal from a prompt until its stop.
     */
    public function isTurnOpen(): bool
    {
        return $this->is_in_turn;
    }

    /**
     * Whether the last turn of the run never came to its stop and nobody stopped it, also asked once the run has ended.
     */
    public function hasUnfinishedTurn(): bool
    {
        return ! $this->is_stop_requested && $this->newestTurnBound()->filter(self::opensTurn(...))->isDefined();
    }

    /**
     * Whether the run lasts as long as its work, as its driver says, so nothing of the work follows once it ended.
     */
    public function spansItsWork(): bool
    {
        return $this->driver::lifetime()->is(RunLifetime::Work);
    }

    /**
     * Whether the agent answered in what the run works for with its tool, and did no other work since.
     */
    public function hasJustAnswered(): bool
    {
        return $this->newestReply()
            ->filter(fn (DriverRunHookCall $reply): bool => $this->firstWorkAfter($reply)->isEmpty())
            ->isDefined();
    }

    // ----------[ Getters ]----------

    /**
     * Everything the turn counts for: what the run works on, first, and what else reached it.
     *
     * @return list<string>
     */
    public function subjects(): array
    {
        return [$this->subject, ...$this->added_subjects];
    }

    /**
     * The prompt that started the newest turn of the run, with what its driver sent; none when the journal saw none.
     *
     * @return Option<DriverRunHookCall>
     */
    public function newestPrompt(): Option
    {
        return $this->newestHookCalls()->prompts()->option();
    }

    /**
     * When the newest hook call came; none without one, and for a run read without its activity.
     *
     * @return Option<Carbon>
     */
    public function newestCallAt(): Option
    {
        return Option::fromValue($this->getAttribute('newest_call_at'));
    }

    /**
     * When the run last showed that its driver lives: a change of its own, or the newest hook call it reported.
     */
    public function lastActiveAt(): CarbonImmutable
    {
        $changedAt = CarbonImmutable::instance($this->updated_at);

        return $this->newestCallMade()
            ->map(static fn (DriverRunHookCall $call): CarbonImmutable => $changedAt->max($call->created_at))
            ->getOrElse($changedAt);
    }

    /**
     * The run's own allowed tool requests in the current turn.
     *
     * @return ModelQuery<DriverRunHookCall>
     */
    public function deliveryRequests(): ModelQuery
    {
        $calls = $this->hookCalls();

        return $this->ownCallsInTurn($calls)->toolRequestsNewestFirst()->unrefused()
            ->whereIn('decision', [HookDecision::Allow, HookDecision::Neutral]);
    }

    /**
     * The driver whose launcher runs the run's background processes: its own in its agent's container, else the
     * terminal driver of its provider, which runs them on the user's machine.
     *
     * @return class-string<Driver>
     */
    public function processDriver(): string
    {
        if ($this->worksInAgentContainer()) {
            return $this->driver;
        }

        $providers = Container::getInstance()->make(AccountProviderRegistry::class);

        return $providers->ofDriver($this->driver)->terminalDriver();
    }

    /**
     * The run whose container or terminal runs the programs of this one: itself, or for a native agent the run of that
     * driver.
     */
    public function machineRun(): self
    {
        return Option::fromValue($this->hostRun)->getOrElse($this);
    }

    /**
     * Where the run works: its own id, its actor and its subject.
     */
    public function origin(): RunOrigin
    {
        return new RunOrigin($this->id, $this->actor_id, $this->subject);
    }

    /**
     * The receipt of the image the run ran on, for the session of the actor on the driver; none when the run has
     * ended, is another actor's or ran on another driver.
     *
     * @param  Actor  $actor
     * @param  class-string<Driver>  $driver
     * @return Option<DriverImageData>
     */
    public function imageForSession(Actor $actor, string $driver): Option
    {
        return $this->driver_image->filter(fn (): bool => $this->isActorsOpenRun($actor, $driver));
    }

    /**
     * The provider's own id of the conversation the run works in, as its first hook call named it.
     *
     * @return Option<string>
     */
    public function providerSessionId(): Option
    {
        return $this->hookCalls()->oldest('number')->option()
            ->flatMap(static fn (DriverRunHookCall $first): Option => $first->asResource()->providerSessionId());
    }

    /**
     * The turn the run is in: the run itself for a headless one; none for a terminal between two turns.
     *
     * @return Option<string>
     */
    public function turnInHandId(): Option
    {
        if ($this->type->isNot(DriverRunType::Terminal)) {
            return new Some($this->id);
        }

        return $this->current_turn_id;
    }

    /**
     * The turn the hook call belongs to: the run itself for a headless run, a new turn for a session start that follows
     * no compaction, a resumed session or a call between turns, and the turn in hand for every other call. The end of a
     * session belongs to the turn before it, also when that is over.
     */
    public function turnIdFor(HookCall $call, bool $isLate = false): string
    {
        if ($this->type->isNot(DriverRunType::Terminal)) {
            return $this->id;
        }

        $isFreshSession = $call->isOf(HookType::SessionStarted) && ! $call->isAfterCompaction();
        $isNewTurn = $isFreshSession || $call->isOf(HookType::SessionResumed);

        if ($isNewTurn) {
            return (string) Str::ulid();
        }

        return $this->startedTurnOf($call, $isLate)->getOrCall(static fn (): string => (string) Str::ulid());
    }

    /**
     * Why the run keeps its agent busy, for as long as its driver says; none when it does not.
     *
     * @return Option<string>
     */
    public function busyNotice(): Option
    {
        $period = $this->driver::busyWhile();

        $isBusy = match ($period) {
            BusyPeriod::Turn => $this->isTurnOpen(),
            BusyPeriod::Terminal => $this->isActive(),
        };

        return Option::when($isBusy, $period->notice());
    }

    /**
     * The tools of the types the run used, such as the commands it ran, the newest first, at most the limit, each with
     * the hook call made when it finished.
     *
     * @param  list<ToolType>  $types
     * @param  int  $limit
     * @return list<DriverRunToolCall>
     */
    public function toolCallsOfTypes(array $types, int $limit): array
    {
        return $this->toolCallsOf($this->getNewestToolRequests($types, $limit));
    }

    /**
     * The tool of one of the types the run used in the request, with the hook call made when it finished; none for a request
     * of another type or another run.
     *
     * @param  list<ToolType>  $types
     * @param  string  $requestId
     * @return Option<DriverRunToolCall>
     */
    public function toolCallOfRequest(array $types, string $requestId): Option
    {
        $requests = $this->hookCalls()->whereKey($requestId)->whereIn('tool_type', $types)->get();

        return Option::fromValue(array_first($this->toolCallsOf($requests)));
    }

    /**
     * The request for a shell command a native child made under the id; none for a request of the agent itself.
     *
     * @param  string  $requestId
     * @return Option<DriverRunHookCall>
     */
    public function shellRequestOfNative(string $requestId): Option
    {
        return $this->hookCalls()->whereKey($requestId)->byAnyNative()->option()
            ->filter(static fn (DriverRunHookCall $request): bool => $request->shellCommand()->isDefined());
    }

    /**
     * The tool of each request a native child made, as toolCallsOf() gives them, with a file named by its path from the
     * child's own worktree or the run's working folder.
     *
     * @param  Collection<int, DriverRunHookCall>  $requests
     * @return list<DriverRunToolCall>
     */
    public function toolCallsOfNative(Collection $requests): array
    {
        $files = RunFiles::of($this);

        return array_map(
            static fn (DriverRunToolCall $call): DriverRunToolCall => $call->withFilePath($files->pathOfNative(...)),
            $this->toolCallsOf($requests),
        );
    }

    /**
     * The id of the request the hook call answers when it finishes a tool; none for any other hook call, and for one
     * that names no tool or request.
     *
     * @param  HookCalled  $call
     * @return Option<string>
     */
    public function requestIdFinishedBy(HookCalled $call): Option
    {
        if (! $call->isToolFinish()) {
            return new None();
        }

        foreach ($call->toolUseId as $driverCallId) {
            foreach ($call->toolName as $toolName) {
                return $this->requestIdOf($toolName, $driverCallId);
            }
        }

        return new None();
    }

    /**
     * The id of the request a finish of the tool with the driver's id answers: the one request of the run with that id,
     * let through, and finished once; none for a missing, reused or older id.
     *
     * @param  string  $toolName
     * @param  string  $callId
     * @return Option<string>
     */
    public function requestIdOf(string $toolName, string $callId): Option
    {
        return $this->matcherFor($toolName, $callId)->requestOf($toolName, $callId)->map(self::idOf(...));
    }

    /**
     * What the agent wrote at each stop the journal refused after its newest answer and before any other work: words that
     * only close that answer.
     *
     * @return list<string>
     */
    public function wordsClosingReply(): array
    {
        foreach ($this->newestReply() as $reply) {
            $stops = $this->callsInTurnAfter($reply)->refusedStops();

            foreach ($this->firstWorkAfter($reply) as $work) {
                $stops->where('number', '<', $work->number);
            }

            return $stops->get()
                ->flatMap(static fn (DriverRunHookCall $stop): array => [...$stop->asResource()->closingWords()])
                ->values()
                ->all();
        }

        return [];
    }

    /**
     * What the agent wrote each time it wanted to stop and the journal kept it working, in order; a stop without words
     * gives none.
     *
     * @return list<string>
     */
    public function textsOfRefusedStops(): array
    {
        return $this->allRefusedStops()
            ->flatMap(static fn (DriverRunHookCall $stop): array => [...$stop->asResource()->closingWords()])
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): DriverRunResource
    {
        return DriverRunResource::from($this);
    }

    /**
     * The key of the account provider whose driver the run is on.
     */
    public function providerKey(): string
    {
        $provider = $this->driver::provider();

        return new $provider()->key();
    }

    /**
     * What a hook payload of the run says about a tool, read by the driver the run is on.
     *
     * @param  array<string, mixed>  $payload
     * @return HookToolUse
     */
    public function toolUseOf(array $payload): HookToolUse
    {
        return $this->hooks()->toolUseOf($payload);
    }

    /**
     * The native child a hook payload of the run reports, read by the driver the run is on; none for any other payload.
     *
     * @param  array<string, mixed>  $payload
     * @return Option<NativeSubagentSighting>
     */
    public function nativeOf(array $payload): Option
    {
        return $this->hooks()->nativeOf($payload);
    }

    /**
     * The hash a run's token is stored as.
     */
    public static function hashOf(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * The id the run's driver gave the tool call a request to a journal tool belongs to; none when it sent none.
     *
     * @param  array<string, mixed>  $meta  what the driver sent beside the request
     * @return Option<string>
     */
    public function toolCallIdOf(array $meta): Option
    {
        return $this->hooks()->toolCallIdOf($meta);
    }

    /**
     * The key of the native child that made the tool call; none for a call of the agent itself.
     *
     * @param  string  $driverCallId
     * @return Option<string>
     */
    public function callingNativeKeyOf(string $driverCallId): Option
    {
        $call = $this->toolCallsWithDriverIds([$driverCallId])->option();

        return $call->flatMap(static fn (DriverRunHookCall $found): Option => $found->native_key);
    }

    /**
     * How the driver of the run writes its hook payloads.
     */
    public function hooks(): ProviderHookProtocol
    {
        return Container::getInstance()->make(AccountProviderRegistry::class)->hooksOfDriver($this->driver);
    }

    /**
     * The key of a native child: the same for all its hook calls, and distinct for every session and child.
     */
    public function nativeKeyOf(NativeSubagentIdentity $child): string
    {
        $sessionKey = $this->driver::sessionKey();

        return hash('sha256', "{$sessionKey}|{$child->session}|{$child->occurrence}");
    }

    /**
     * The request for a native child that waits for one to start; none when several wait, as nothing says which is
     * meant.
     *
     * @return Option<DriverRunHookCall>
     */
    public function onlyAwaitingNativeRequest(): Option
    {
        $waiting = $this->awaitingNativeRequests()->whereIn('turn_id', [...$this->turnInHand()])->limit(2)->get();

        return Option::when($waiting->count() === 1, $waiting->first());
    }

    /**
     * The number of the newest hook call of the run; 0 before its first.
     */
    public function newestHookCallNumber(): int
    {
        return $this->newestCallMade()
            ->map(static fn (DriverRunHookCall $call): int => $call->number)
            ->getOrElse(0);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a run that has ended.
     */
    private function assertOpen(): void
    {
        if ($this->is_ended) {
            throw DriverRunRefused::ended($this->id);
        }
    }

    /**
     * Refuses another turn than the one the run works on; without a turn named, the one in hand is meant.
     *
     * @param  Option<string>  $turnId
     */
    private function assertWorksOn(Option $turnId): void
    {
        foreach ($turnId as $meantId) {
            if ($this->current_turn_id->select($meantId)->isEmpty()) {
                throw DriverRunRefused::turnEnded();
            }
        }
    }

    // ----------[ Internals ]----------

    /**
     * Keeps a reported diagnostic on the one request that has no result yet.
     */
    private function recordReportedToolFailures(HookCall $call): void
    {
        foreach ($call->toolFailures as $failure) {
            $matcher = $this->matcherFor($failure->toolName, $failure->callId);

            foreach ($matcher->unreportedRequestOf($failure->toolName, $failure->callId) as $request) {
                $data = ToolRefusalData::new($failure->toolName, $failure->output);

                $request->refuse($data);
            }
        }
    }

    /**
     * The requests and finishes the run received for the driver's call.
     */
    private function matcherFor(string $toolName, string $callId): ToolCallMatcher
    {
        $requests = $this->getRequestsOfDriverCall($toolName, $callId)->all();
        $finishes = $this->getFinishesOfDriverCall($toolName, $callId)->all();

        return new ToolCallMatcher([...$requests, ...$finishes], $this->hooks());
    }

    /**
     * The folder a terminal's driver says it starts in, for a run that began before its copy of the project was there.
     *
     * @param  HookCall  $call
     * @return Option<string>
     */
    private function reportedFolderOf(HookCall $call): Option
    {
        return $call->workingFolder()->filter(fn (): bool => $this->isStart($call));
    }

    /**
     * Whether it is start.
     *
     * @param  HookCall  $call
     * @return bool
     */
    private function isStart(HookCall $call): bool
    {
        return $this->type->is(DriverRunType::Terminal) && $call->isOf(HookType::SessionStarted);
    }

    /**
     * How many turns of the agent on the same subject were cut off in a row just before this one.
     */
    private function timesCutOffBefore(): int
    {
        return self::query()->forOrigin($this->actor_id, $this->subject)
            ->whereKeyNot($this->id)
            ->newestFirst()
            ->option()
            ->map(static fn (self $previous): int => $previous->times_cut_off)
            ->getOrElse(0);
    }

    /**
     * Whether the driver ended its turn and the journal let it, so only its last words were lost.
     */
    private function hasDriverStopped(): bool
    {
        return $this->newestTurnBound()->filterNot(self::opensTurn(...))->isDefined();
    }

    /**
     * The turn the run works on now: the run itself when it is one turn, and else the open turn of its terminal; none
     * between two of those.
     *
     * @return Option<string>
     */
    private function turnInHand(): Option
    {
        if ($this->type->is(DriverRunType::Terminal)) {
            return $this->current_turn_id;
        }

        return new Some($this->id);
    }

    /**
     * The turn of the newest hook call.
     *
     * @return Option<string>
     */
    private function lastTurnId(): Option
    {
        return $this->newestCallMade()->flatMap(static fn (DriverRunHookCall $last): Option => $last->turn_id);
    }

    /**
     * How full the context is once the call came in; none right after a compaction, when the driver still reports the
     * size from before it.
     *
     * @param  HookCall  $call
     * @return Option<int>
     */
    private function contextPercentAfter(HookCall $call): Option
    {
        if ($call->isAfterCompaction()) {
            return new None();
        }

        return $call->contextPercent()->orElse($this->context_percent);
    }

    /**
     * At how many tokens the context is full once the call came in: what the call says, and none for a call that tells how
     * full it is without a size, as of a terminal whose user leaves that to the driver again.
     *
     * @param  HookCall  $call
     * @return Option<int>
     */
    private function contextWindowAfter(HookCall $call): Option
    {
        if ($call->contextPercent()->isDefined()) {
            return $call->reportedWindow();
        }

        return $call->reportedWindow()->orElse($this->context_window);
    }

    /**
     * The request of the tool the agent last answered with in this turn, in what the run works for.
     *
     * @return Option<DriverRunHookCall>
     */
    private function newestReply(): Option
    {
        return $this->deliveryRequests()->where('delivery_subject', $this->subject)->option();
    }

    /**
     * The first call after the answer that is no part of it: other work, a new prompt or a message elsewhere.
     *
     * @param  DriverRunHookCall  $reply
     * @return Option<DriverRunHookCall>
     */
    private function firstWorkAfter(DriverRunHookCall $reply): Option
    {
        return $this->callsInTurnAfter($reply)->beyondReplyIn($this->subject, self::WORK_TYPES)->option();
    }

    /**
     * The run's own calls in this turn after the given one, in their order.
     *
     * @param  DriverRunHookCall  $call
     * @return ModelQuery<DriverRunHookCall>
     */
    private function callsInTurnAfter(DriverRunHookCall $call): ModelQuery
    {
        return $this->ownCallsInTurn($this->hookCallsAfter($call->number));
    }

    /**
     * Whether the journal received the call before the newest one it recorded, as after a request that was cut off.
     */
    private function isBeforeNewest(HookCall $call): bool
    {
        return $this->firstNewestHookCall()
            ->filter(static fn (DriverRunHookCall $newest): bool => $newest->isNewerThan($call))
            ->isDefined();
    }

    /**
     * The turn that was started before the call: the one in hand, or the last one for a late call or the end of a
     * session; none between two turns.
     *
     * @param  HookCall  $call
     * @param  bool  $isLate
     * @return Option<string>
     */
    private function startedTurnOf(HookCall $call, bool $isLate): Option
    {
        if ($isLate || $call->isOf(HookType::SessionEnded)) {
            return $this->current_turn_id->orElse($this->lastTurnId());
        }

        return $this->current_turn_id;
    }

    /**
     * Limits the calls to the current turn and the run's own agent.
     *
     * @param  HasMany<DriverRunHookCall, $this>  $calls
     * @return ModelQuery<DriverRunHookCall>
     */
    private function ownCallsInTurn(HasMany $calls): ModelQuery
    {
        $query = $calls->getQuery()->whereIn('turn_id', [...$this->turnInHand()]);

        if ($this->isObserved()) {
            return $query;
        }

        return $query->whereNull('native_key');
    }

    /**
     * Links a native child that starts to the request for one that waits, as its driver does not say which request
     * started it. Several that wait prove nothing: the finish of the right one then links them. Nothing for a child
     * that started before.
     */
    private function linkStartedNative(HookCall $call): void
    {
        $started = $this->nativeOf($call->payload)->filter(
            static fn (NativeSubagentSighting $seen): bool => $seen->isStarted,
        );

        foreach ($started as $seen) {
            $key = $this->nativeKeyOf($seen->identity());

            if ($this->hasNativeDispatches($key)) {
                return;
            }

            foreach ($this->onlyAwaitingNativeRequest() as $request) {
                $request->linkDispatchedNative(new Some($key));
            }
        }
    }

    /**
     * Ends the run of the native child whose stop the call reports and the journal let through.
     */
    private function endStoppedNative(ObservedHookCall $observed): void
    {
        $stopped = $this->nativeOf($observed->call->payload)
            ->filter(static fn (NativeSubagentSighting $seen): bool => ! $seen->isStarted)
            ->filterNot(static fn (): bool => $observed->response->decision->isRefusal());

        foreach ($stopped as $seen) {
            foreach (self::query()->openOfNative($this->nativeKeyOf($seen->identity()))->option() as $run) {
                $run->end();
            }
        }
    }

    /**
     * Links the request of a finished tool to the native child its answer names. A child linked to another request until
     * now changes places with it.
     */
    private function linkDispatchedNative(DriverRunHookCall $finish, HookCall $call): void
    {
        foreach ($this->hooks()->dispatchedNativeOf($call->payload) as $child) {
            $key = $this->nativeKeyOf($child);

            foreach ($this->requestFinishedBy($finish) as $request) {
                if ($request->hasDispatched($key)) {
                    return;
                }

                foreach ($this->firstNativeDispatch($key) as $other) {
                    $other->linkDispatchedNative($request->dispatched_native_key);
                }

                $request->linkDispatchedNative(new Some($key));
            }
        }
    }

    /**
     * The tool of each request, with the hook call made when it finished.
     *
     * @param  Collection<int, DriverRunHookCall>  $requests
     * @return list<DriverRunToolCall>
     */
    private function toolCallsOf(Collection $requests): array
    {
        $callIds = $requests->flatMap(self::driverCallIdsOf(...))->unique()->values()->all();
        $matcher = new ToolCallMatcher($this->getToolCallsWithDriverIds($callIds)->values()->all(), $this->hooks());
        $calls = [];

        foreach ($requests as $request) {
            $calls[] = $this->toolCallOf($request, $matcher);
        }

        return $calls;
    }

    /**
     * The request of the tool the hook call finished; none for one that names no tool or request.
     *
     * @param  DriverRunHookCall  $finish
     * @return Option<DriverRunHookCall>
     */
    private function requestFinishedBy(DriverRunHookCall $finish): Option
    {
        foreach ($finish->tool_name as $toolName) {
            return $finish->driver_call_id->flatMap($this->firstRequestsOfDriverCall($toolName, ?));
        }

        return None::create();
    }

    /**
     * Whether a user typed the prompt in the terminal. One of the journal goes on with the work of the turn before.
     */
    private function isPromptOfUser(HookCall $call): bool
    {
        return $this->isNewTerminalTurn($call) && ! JournalPrompt::isGiven((string) $call->promptText());
    }

    /**
     * Whether the call is a prompt to a terminal's driver, which starts a new turn.
     */
    private function isNewTerminalTurn(HookCall $call): bool
    {
        return $this->type->is(DriverRunType::Terminal) && $call->isOf(HookType::PromptSubmitted);
    }

    /**
     * Whether the actor still works in this run, on this driver.
     */
    private function isActorsOpenRun(Actor $actor, string $driver): bool
    {
        return ! $this->is_ended && $this->actor_id === $actor->actorId() && $this->driver === $driver;
    }

    /**
     * The tool the request named, with what it answered once its one finish came. A tool of the journal that refused has
     * ended with its reason, also when the driver sends no finish.
     */
    private function toolCallOf(DriverRunHookCall $request, ToolCallMatcher $matcher): DriverRunToolCall
    {
        $toolUse = $this->toolUseOf($request->payload);
        $finishCall = $matcher->finishOf($request->asResource());
        $refusal = $request->refusal->filter(static fn (): bool => $request->isAllowedRequest());
        $finish = $finishCall->map($this->toolUseOfCall(...))->orElse($refusal->map(HookToolUse::failedFor(...)));
        $lastCall = $finishCall->orElse($refusal->map(static fn (): DriverRunHookCall => $request));

        $output = $finish->map(static fn (HookToolUse $finished): string => $finished->output);
        $printed = $finish->flatMap(static fn (HookToolUse $finished): Option => $finished->printed);
        $asResource = $request->asResource();
        $webPages = $finish->map(static fn (HookToolUse $finished): array => $finished->webPages)->getOrElse([]);

        return new DriverRunToolCall(
            request: $asResource,
            input: $toolUse->input,
            output: $output,
            printed: $printed,
            workingFolder: $this->working_folder,
            webPages: $webPages,
            finishedAt: $lastCall->flatMap(
                static fn (DriverRunHookCall $call): Option => Option::fromValue($call->created_at),
            ),
            purpose: $toolUse->purpose,
            isAboutFile: $toolUse->isAboutFile,
            hasFailed: $finish->map(static fn (HookToolUse $finished): bool => $finished->hasFailed)->getOrElse(false),
        );
    }

    /**
     * What the hook call's payload says about its tool.
     */
    private function toolUseOfCall(DriverRunHookCall $call): HookToolUse
    {
        return $this->toolUseOf($call->payload);
    }

    /**
     * The id the driver gave the request's tool call, as a list of none or one.
     *
     * @param  DriverRunHookCall  $request
     * @return list<string>
     */
    private static function driverCallIdsOf(DriverRunHookCall $request): array
    {
        return $request->driver_call_id->map(static fn (string $id): array => [$id])->getOrElse([]);
    }

    /**
     * The id of a hook call.
     */
    private static function idOf(DriverRunHookCall $call): string
    {
        return $call->id;
    }

    /**
     * The turn the newest hook call of the run belongs to; none when there is no call or it names none.
     *
     * @return Option<string>
     */
    private function newestHookCallTurnId(): Option
    {
        return $this->newestHookCalls()->select(['id', 'turn_id'])->option()
            ->flatMap(static fn (DriverRunHookCall $call): Option => $call->turn_id);
    }

    /**
     * What the newest hook call was, without what its driver sent with it, which can be large.
     *
     * @return Option<DriverRunHookCall>
     */
    private function newestCallMade(): Option
    {
        return $this->newestHookCalls()->select(self::CALL_FACTS)->option();
    }

    /**
     * Whether the prompt or stop leaves a turn open: a prompt, or a stop the journal refused.
     */
    private static function opensTurn(DriverRunHookCall $bound): bool
    {
        return $bound->event === HookType::PromptSubmitted->value || $bound->refusal->isDefined();
    }

    /**
     * The newest prompt or stop of the run, without what its driver sent with it.
     *
     * @return Option<DriverRunHookCall>
     */
    private function newestTurnBound(): Option
    {
        return $this->newestTurnBounds()->select(self::CALL_FACTS)->option();
    }

    /**
     * Whether a turn runs after the hook call. Without the prompt of a terminal's turn, as after an update of the
     * journal, its first call that only a turn makes shows it.
     */
    private function isInTurnAfter(ObservedHookCall $observed): bool
    {
        if ($this->type->isNot(DriverRunType::Terminal)) {
            return $this->is_in_turn;
        }

        if ($this->is_stop_requested || $observed->endsTurn()) {
            return false;
        }

        $isWork = array_any(self::TURN_EVENTS, $observed->call->isOf(...));

        return $this->is_in_turn
            || $observed->opensTurn()
            || ($isWork && $this->newestTurnBounds()->doesntExist());
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the runs to those of the period of work.
     *
     * @param  Builder<self>  $query
     * @param  string  $workScopeId
     */
    #[Scope]
    protected function inWorkScope(Builder $query, string $workScopeId): void
    {
        $query->where('work_scope_id', $workScopeId);
    }

    /**
     * Limits the runs to those that work for the subject, such as record:<id>.
     *
     * @param  Builder<self>  $query
     * @param  string  $subject
     */
    #[Scope]
    protected function withSubject(Builder $query, string $subject): void
    {
        $query->where('subject', $subject);
    }

    /**
     * Limits the runs to those whose turn runs now: the newest run of its subject, in the middle of a turn.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function working(Builder $query): void
    {
        $query->inTurn()->whereNotExists(
            static fn (Query\Builder $newer) => $newer->from('driver_runs as newer')
                ->whereColumn('newer.subject', 'driver_runs.subject')
                ->whereColumn('newer.id', '>', 'driver_runs.id'),
        );
    }

    /**
     * Limits the runs to those that work for one of the subjects.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $subjects
     */
    #[Scope]
    protected function withSubjects(Builder $query, array $subjects): void
    {
        $query->whereIn('subject', $subjects);
    }

    /**
     * Limits the runs to the turns that have not ended and started before the time.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $started
     */
    #[Scope]
    protected function openTurnsStartedBefore(Builder $query, CarbonInterface $started): void
    {
        $query->notEnded()->where('type', DriverRunType::Turn)->where('created_at', '<', $started);
    }

    /**
     * Limits the runs to those that were cut off and whose agent still has to go on, the oldest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function toGoOn(Builder $query): void
    {
        $query->where('is_to_go_on', true);
    }

    /**
     * Limits the runs to those that were open at some moment between the two times.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $start
     * @param  CarbonInterface  $end
     */
    #[Scope]
    protected function openBetween(Builder $query, CarbonInterface $start, CarbonInterface $end): void
    {
        $query->where('created_at', '<=', $end)->where(static fn (Builder $open): Builder => $open
            ->where('is_ended', false)
            ->orWhere('updated_at', '>=', $start));
    }

    /**
     * Limits the runs to the open ones of native children that sent no call since the time and have no tool running.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $since
     */
    #[Scope]
    protected function observedQuietSince(Builder $query, CarbonInterface $since): void
    {
        $query->notEnded()
            ->where('type', DriverRunType::Observed)
            ->where('created_at', '<', $since)
            ->whereDoesntHave('hookCalls', static fn (Builder $calls): Builder => $calls
                ->where('created_at', '>=', $since))
            ->whereDoesntHave('hookCalls', static fn (Builder $calls): Builder => $calls
                ->where('event', HookType::ToolRequested->value)
                ->stillRunning());
    }

    /**
     * Limits the runs to those with a tool of their own agent still running in the turn they are in; of several tools
     * used at once, one is enough.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function usingTool(Builder $query): void
    {
        $query->whereHas('hookCalls', static fn (Builder $calls): Builder => $calls
            ->whereColumn('driver_run_hook_calls.turn_id', 'driver_runs.current_turn_id')
            ->where('event', HookType::ToolRequested->value)
            ->where(static fn (Builder $own): Builder => $own
                ->whereNull('driver_run_hook_calls.native_key')
                ->orWhereNotNull('driver_runs.host_run_id'))
            ->stillRunning());
    }

    /**
     * Limits the query to the runs in a terminal that began at or after the time.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $since
     */
    #[Scope]
    protected function inTerminalSince(Builder $query, CarbonInterface $since): void
    {
        $query->where('type', DriverRunType::Terminal)->where('created_at', '>=', $since);
    }

    /**
     * Limits the runs to those of the actor that work for the subject.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     * @param  string  $subject
     */
    #[Scope]
    protected function forOrigin(Builder $query, string $actorId, string $subject): void
    {
        $query->withSubject($subject)->where('actor_id', $actorId);
    }

    /**
     * Limits the runs to the one that holds the hook call.
     *
     * @param  Builder<self>  $query
     * @param  string  $hookCallId
     */
    #[Scope]
    protected function withHookCall(Builder $query, string $hookCallId): void
    {
        $query->whereHas('hookCalls', static fn (Builder $calls): Builder => $calls->whereKey($hookCallId));
    }

    /**
     * Limits the runs to the one that made the shell call of the id: that of the saved tool request, or of the process.
     *
     * @param  Builder<self>  $query
     * @param  string  $callId
     */
    #[Scope]
    protected function forShellCall(Builder $query, string $callId): void
    {
        $query->withHookCall($callId)->orWhereIn(
            'id',
            static fn (Query\Builder $processes) => $processes->from('processes')->where('id', $callId)->select('run_id'),
        );
    }

    /**
     * Limits the runs to those nobody requested to stop.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notStopRequested(Builder $query): void
    {
        $query->where('is_stop_requested', false);
    }

    /**
     * Limits the runs to those that have not ended and that nobody requested to stop.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->notEnded()->notStopRequested();
    }

    /**
     * Limits the runs to the actor's that have not ended.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function openOfActor(Builder $query, string $actorId): void
    {
        $query->notEnded()->where('actor_id', $actorId);
    }

    /**
     * Limits the runs to those of the actors, ended or not.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     * @return void
     */
    #[Scope]
    protected function forActors(Builder $query, array $actorIds): void
    {
        $query->whereIn('actor_id', $actorIds);
    }

    /**
     * Limits the runs to those in which something happened since the time.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $since
     */
    #[Scope]
    protected function changedSince(Builder $query, CarbonInterface $since): void
    {
        $query->where('updated_at', '>=', $since);
    }

    /**
     * Limits the runs to the newest of each of the actors, picked by the database.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function newestOfActors(Builder $query, array $actorIds): void
    {
        $query->whereIn('id', static fn (Query\Builder $newest): Query\Builder => $newest->from('driver_runs')
            ->selectRaw('distinct on (actor_id) id')
            ->whereIn('actor_id', $actorIds)
            ->orderBy('actor_id')
            ->orderByDesc('created_at')
            ->orderByDesc('id'));
    }

    /**
     * Limits the runs to those in the middle of a turn, as isTurnOpen says of one.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inTurn(Builder $query): void
    {
        $query->where('is_in_turn', true);
    }

    /**
     * Limits the runs to those that have not ended.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notEnded(Builder $query): void
    {
        $query->where('is_ended', false);
    }

    /**
     * Limits the runs to the one a native child works in now, by the key its calls carry.
     *
     * @param  Builder<self>  $query
     * @param  string  $nativeKey
     */
    #[Scope]
    protected function openOfNative(Builder $query, string $nativeKey): void
    {
        $query->notEnded()->where('native_key', $nativeKey);
    }

    /**
     * Limits the runs to those whose calls come in with the token of the host run: that run and those of its native
     * children.
     *
     * @param  Builder<self>  $query
     * @param  string  $hostRunId
     */
    #[Scope]
    protected function inHostRun(Builder $query, string $hostRunId): void
    {
        $query->where(static fn (Builder $runs): Builder => $runs
            ->whereKey($hostRunId)
            ->orWhere('host_run_id', $hostRunId));
    }

    /**
     * Limits the runs to those whose context the agent still holds: every turn, whose session the next one goes on with,
     * and a terminal that is open.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function holdingContext(Builder $query): void
    {
        $query->where(static fn (Builder $held): Builder => $held
            ->where('is_ended', false)
            ->orWhere('type', DriverRunType::Turn));
    }

    /**
     * Limits the runs to those whose agent reported how full its context is.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function reportingContext(Builder $query): void
    {
        $query->whereNotNull('context_percent');
    }

    /**
     * Adds to each run when its newest hook call came, as newest_call_at.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withActivity(Builder $query): void
    {
        $query->addSelect([
            'newest_call_at' => static fn (Query\Builder $calls): Query\Builder => $calls->from('driver_run_hook_calls')
                ->select('driver_run_hook_calls.created_at')
                ->whereColumn('driver_run_hook_calls.driver_run_id', 'driver_runs.id')
                ->orderByDesc('driver_run_hook_calls.number')
                ->limit(1),
        ])->withCasts(['newest_call_at' => 'datetime']);
    }

    /**
     * Limits the runs to those whose driver reported at how many tokens the context is full.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function reportingContextWindow(Builder $query): void
    {
        $query->whereNotNull('context_window');
    }

    /**
     * Limits the runs to those that work in one of the folders.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $folders
     */
    #[Scope]
    protected function inFolders(Builder $query, array $folders): void
    {
        $query->whereIn('working_folder', $folders);
    }

    /**
     * Keeps the newest run of each of the actors about each of the subjects.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     * @param  list<string>  $subjects
     */
    #[Scope]
    protected function newestOfEach(Builder $query, array $actorIds, array $subjects): void
    {
        $query->forActors($actorIds)
            ->withSubjects($subjects)
            ->distinct(['actor_id', 'subject'])
            ->orderBy('actor_id')
            ->orderBy('subject')
            ->newestFirst();
    }

    /**
     * Orders the runs the newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * The run, open or ended, whose token this is, the newest first of those that shared it in a driver that stayed open:
     * a command a run started in the background reports with it after the run ended.
     *
     * @param  Builder<self>  $query
     * @param  string  $token
     */
    #[Scope]
    protected function issuedToken(Builder $query, string $token): void
    {
        $hash = self::hashOf($token);

        $query->where(static fn (Builder $issued): Builder => $issued
            ->where('token_hash', $hash)
            ->orWhere('reused_token_hash', $hash))
            ->newestFirst();
    }

    /**
     * Limits the runs to the one that holds the token, while it has not ended.
     *
     * @param  Builder<self>  $query
     * @param  string  $token
     */
    #[Scope]
    protected function withToken(Builder $query, string $token): void
    {
        $query->notEnded()->issuedToken($token);
    }

    /**
     * Limits the runs to those whose image has one of the digests.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $digests
     */
    #[Scope]
    protected function onImages(Builder $query, array $digests): void
    {
        $query->whereIn('driver_image->imageDigest', $digests);
    }
}
