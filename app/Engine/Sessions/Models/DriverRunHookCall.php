<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Models;

use App\Engine\Attributes\RawData;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\ModelQuery;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Pruning\Attributes\KeepsNewest;
use App\Engine\Pruning\Contracts\Prunable;
use App\Engine\Sessions\Data\ToolRefusalData;
use App\Engine\Sessions\Dto\CreateDriverRunHookCallData;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Engine\Sessions\Dto\ObservedHookCall;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Sessions\Events\ToolRefusalRecorded;
use App\Engine\Sessions\Models\Concerns\Api\DriverRunHookCallRelationApi;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use App\Engine\Sessions\Subagents\RunSubagents;
use App\Engine\States\Enums\HookType;
use Illuminate\Database\Eloquent;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * One hook call a run's driver made, numbered in the order the run received them.
 *
 * @property string $id
 * @property string $driver_run_id
 * @property int $number
 * @property string $event
 * @property array<string, mixed> $payload
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $tool_name
 * @property ToolType $tool_type
 * @property ClearableOption<string> $detail
 * @property ClearableOption<string> $refusal
 * @property ClearableOption<string> $driver_call_id
 * @property HookDecision|null $decision
 * @property ClearableOption<string> $turn_id
 * @property ClearableOption<string> $native_key
 * @property ClearableOption<string> $dispatched_native_key
 * @property string|null $delivery_subject
 * @property-read DriverRun $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> after(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> awaitingNative()
 * @method static \App\Engine\Domains\ModelQuery<static> beyondReplyIn(string $subject, list<\App\Engine\Drivers\Enums\ToolType> $workTypes)
 * @method static \App\Engine\Domains\ModelQuery<static> byAnyNative()
 * @method static \App\Engine\Domains\ModelQuery<static> byNatives(list<string> $keys)
 * @method static \App\Engine\Domains\ModelQuery<static> dispatchingNatives(list<string> $keys)
 * @method static \App\Engine\Domains\ModelQuery<static> forEndedRuns()
 * @method static \App\Engine\Domains\ModelQuery<static> forJournalTool(string $toolName)
 * @method static \App\Engine\Domains\ModelQuery<static> forPastTurns()
 * @method static \App\Engine\Domains\ModelQuery<static> forServerToolsWithoutEnd(string $turnId)
 * @method static \App\Engine\Domains\ModelQuery<static> forToolTypes(list<\App\Engine\Drivers\Enums\ToolType> $types)
 * @method static \App\Engine\Domains\ModelQuery<static> mentioning(string $recordId)
 * @method static \App\Engine\Domains\ModelQuery<static> nativeStartsAndStopsNewestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> newestOfNatives(list<string> $keys, \App\Engine\States\Enums\HookType $event)
 * @method static \App\Engine\Domains\ModelQuery<static> newestToolRequestOfRuns(list<string> $runIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newestToolRequestsOfEachRun(list<string> $runIds, list<\App\Engine\Drivers\Enums\ToolType> $types, int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> overBy(\Illuminate\Support\Carbon $time)
 * @method static \App\Engine\Domains\ModelQuery<static> prompts()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> refusedStops()
 * @method static \App\Engine\Domains\ModelQuery<static> stillRunning()
 * @method static \App\Engine\Domains\ModelQuery<static> toolFinishesNewestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> toolRequestsAndFinishes()
 * @method static \App\Engine\Domains\ModelQuery<static> toolRequestsNewestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> turnBounds()
 * @method static \App\Engine\Domains\ModelQuery<static> unfollowedShellsOfNatives(\Illuminate\Support\Carbon $from, \Illuminate\Support\Carbon $until)
 * @method static \App\Engine\Domains\ModelQuery<static> unrefused()
 * @method static \App\Engine\Domains\ModelQuery<static> unused()
 * @method static \App\Engine\Domains\ModelQuery<static> withDriverCall(string $toolName, string $driverCallId)
 * @method static \App\Engine\Domains\ModelQuery<static> withDriverCallIds(list<string> $driverCallIds)
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> withoutPayload()
 *
 * @mixin \Eloquent
 */
#[KeepsNewest(self::KEPT)]
#[SequenceNumber('number')]
#[Table('driver_run_hook_calls')]
#[RawData('the hook of a driver as it came in', 'payload')]
final class DriverRunHookCall extends ChildModel implements Prunable
{
    use DriverRunHookCallRelationApi;
    use MatchesNumber;

    /**
     * The key of the setting that holds how many steps of agents are kept.
     */
    public const string KEPT = 'engine.hook_calls_kept';

    /**
     * How many are kept unless a user says otherwise.
     */
    public const int KEPT_DEFAULT = 1000;

    /**
     * How long every call is kept, however many there are, so the calls of a recent run stay whole.
     */
    private const int KEPT_HOURS = 24;

    /**
     * How the name of a journal tool ends that only looks something up, as a pattern of the database.
     */
    private const string LOOK_NAMES = '(search|_index|_read|_overview)$';

    /**
     * What a call of the journal tool delivered to is internal to the engine.
     *
     * @var list<string>
     */
    protected $hidden = ['delivery_subject'];

    /**
     * {@inheritDoc}
     *
     * @column payload array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'tool_name' => ClearableOption::class,
            'tool_type' => ToolType::class,
            'detail' => ClearableOption::class,
            'refusal' => ClearableOption::class,
            'turn_id' => ClearableOption::class,
            'native_key' => ClearableOption::class,
            'dispatched_native_key' => ClearableOption::class,
            'driver_call_id' => ClearableOption::class,
            'decision' => HookDecision::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its run, as the run's call after the ones it has, under the id the journal gave the call when it has
     * one; its event carries what may be kept of what the driver sent.
     */
    public static function create(DriverRun $run, ObservedHookCall $observed, CreateDriverRunHookCallData $data): self
    {
        $hookCall = new self();
        $followsTool = $run->isAfterTool();

        $hookCall->setDriverRun($run);

        $hookCall->fillFromData($data);

        $hookCall->number = $run->newestHookCallNumber() + 1;

        $hookCall->save();

        $call = $observed->call;

        $toolType = $call->toolName->map(static fn (): ToolType => $hookCall->tool_type);
        $natives = RunSubagents::of($run);

        $event = new HookCalled(
            $run->id,
            $run->actor_id,
            $run->subject,
            $call->event,
            toolName: $call->toolName,
            toolType: $toolType,
            shell: $call->shellCall,
            detail: $observed->keptDetail(),
            toolUseId: $call->toolUseId(),
            response: $observed->keptResponse(),
            workingFolder: $run->working_folder,
            hookId: $hookCall->id,
            decision: $observed->response->decision,
            wasStopped: $observed->wasStopped,
            changesContext: $run->wasChanged('context_percent'),
            turnId: new Some($data->turnId),
            native: $natives->reportOf($hookCall, $call->payload),
            usageReport: $call->usageReport(),
            isNativeTool: $call->isNativeTool(),
            panicReason: $call->panicReason(),
            loadedSkill: $call->loadedSkill(),
            isNativeRequest: $call->isNativeRequest(),
            nativeMessage: $natives->messageOf($call->payload),
            isMovedToBackground: $call->isMovedToBackground,
            backgroundEnds: $call->backgroundEnds,
            refusedCallIds: $call->refusedCallIds,
            stoppedBackgroundId: $call->stoppedBackgroundId,
            isFailedTool: $call->isFailedTool,
            question: $observed->keptQuestion(),
            changesWhatShows: self::changesWhatShows($run, $call),
            changesTurn: $run->wasChanged(['is_in_turn', 'current_turn_id']),
            isOnMachine: ! $run->driver::worksInAgentContainer(),
            followsTool: $followsTool,
            contextPercent: Option::fromOption($run->context_percent),
        );

        $hookCall->raise($event);

        return $hookCall;
    }

    // ----------[ Mutations ]----------

    /**
     * Writes the diagnostic of a tool call whose result had no finish hook.
     */
    public function refuse(ToolRefusalData $data): void
    {
        $this->refusal = $data->reason;

        $this->save();

        $this->raise(new ToolRefusalRecorded($this->id));
    }

    /**
     * Keeps which native child the tool of the call started; none when it turns out to be the child of another call.
     *
     * @param  Option<string>  $key
     */
    public function linkDispatchedNative(Option $key = new None()): void
    {
        $this->dispatched_native_key = $key;

        $this->save();
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<DriverRun, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(DriverRun::class, 'driver_run_id');
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the journal received the call after the other one; false when the other has no id yet.
     */
    public function isNewerThan(HookCall $call): bool
    {
        return $call->hookId->filter(fn (string $id): bool => strcmp($id, $this->id) < 0)->isDefined();
    }

    /**
     * Whether the call requested a tool and the journal let it; false for a call saved before its decision was kept.
     */
    public function isAllowedRequest(): bool
    {
        $isAllowed = Option::fromValue($this->decision)->filterNot(self::isRefusal(...))->isDefined();

        return $this->isToolRequest() && $isAllowed;
    }

    /**
     * Whether the journal let this request through and it has no recorded failure.
     */
    public function isUnreportedRequest(): bool
    {
        return $this->isAllowedRequest() && $this->refusal->isEmpty();
    }

    /**
     * Whether the call is about the tool whose call the driver gave the id.
     */
    public function isForDriverCall(string $toolName, string $driverCallId): bool
    {
        $isOfTool = $this->tool_name->select($toolName)->isDefined();

        return $isOfTool && $this->driver_call_id->select($driverCallId)->isDefined();
    }

    /**
     * Whether the tool of the call started the native child.
     */
    public function hasDispatched(string $nativeKey): bool
    {
        return $this->dispatched_native_key->select($nativeKey)->isDefined();
    }

    /**
     * Whether the call is about a tool: its request or its end.
     */
    public function isAboutTool(): bool
    {
        return $this->tool_name->isDefined();
    }

    /**
     * Whether the call requested a tool.
     */
    public function isToolRequest(): bool
    {
        return HookType::ToolRequested->is(HookType::tryFrom($this->event));
    }

    /**
     * Whether the call reports that a tool finished.
     */
    public function isToolFinish(): bool
    {
        return HookType::ToolFinished->is(HookType::tryFrom($this->event));
    }

    // ----------[ Getters ]----------

    /**
     * The tool of this request among those of the requests its native agent made; none when it gives none.
     *
     * @param  Eloquent\Collection<int, DriverRunHookCall>  $requests
     * @return Option<DriverRunToolCall>
     */
    public function toolCallAmong(Eloquent\Collection $requests): Option
    {
        return Option::fromValue(array_first($this->root->toolCallsOfNative($requests)));
    }

    /**
     * The calls of more than a day ago that nothing reads back. A run that goes on still reads those of its newest
     * turn, its refusals, and what started or came from a native agent. The ids follow the time, so the newer calls,
     * which are nearly all of them, are not read.
     *
     * @return ModelQuery<self>
     */
    #[Override]
    public function prunable(): ModelQuery
    {
        $keptSince = now()->subHours(self::KEPT_HOURS);

        return self::queryUnder(DriverRun::query())
            ->unused()
            ->where('id', '<=', strtolower((string) Str::ulid($keptSince)))
            ->where('created_at', '<=', $keptSince)
            ->newestFirst();
    }

    /**
     * The model the call requests for a native agent; none when it names none.
     *
     * @return Option<string>
     */
    public function askedModel(): Option
    {
        return Option::fromValue($this->payload['tool_input']['model'] ?? null)->filter(is_string(...));
    }

    /**
     * The shell command the call requested; none for a call about another tool, or one whose input was not kept.
     *
     * @return Option<string>
     */
    public function shellCommand(): Option
    {
        return Option::fromValue($this->payload['tool_input']['command'] ?? null)
            ->filter(fn (mixed $command): bool => $this->tool_type->is(ToolType::Shell) && is_string($command));
    }

    /**
     * The description the agent gave the shell command of the call; none when it gave none, as with a driver that takes
     * none.
     *
     * @return Option<string>
     */
    public function shellPurpose(): Option
    {
        return $this->shellCommand()
            ->flatMap(fn (): Option => Option::fromValue($this->payload['tool_input']['description'] ?? null))
            ->filter(static fn (mixed $purpose): bool => is_string($purpose) && filled($purpose));
    }

    /**
     * The shell command the call starts: one the agent itself requested to run and the states let through; none for any
     * other, such as a command of a native agent, which shows at that native agent and gets a process once it runs for
     * long.
     *
     * @param  HookCall  $call
     * @return Option<ShellCall>
     */
    public function startedShell(HookCall $call): Option
    {
        return $call->shellCall->filter(fn (): bool => $this->isAllowedToRun($call));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): DriverRunHookCallResource
    {
        return DriverRunHookCallResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * Limits the calls to those before the newest turn of their run that the run is done with.
     *
     * @param  Builder<self>  $calls
     */
    private static function isOfPastTurn(Builder $calls): void
    {
        $calls->forPastTurns();
    }

    /**
     * Narrows the calls to the requests and finishes of a tool of one of the types.
     *
     * @param  Builder<self>  $calls
     * @param  list<ToolType>  $types
     */
    private static function isOfTool(Builder $calls, array $types): void
    {
        $calls->toolRequestsAndFinishes()->forToolTypes($types);
    }

    /**
     * Narrows the calls to the requests of a journal tool that looks something up.
     *
     * @param  Builder<self>  $calls
     */
    private static function isLookInJournal(Builder $calls): void
    {
        $calls->where('event', HookType::ToolRequested->value)
            ->where('tool_type', ToolType::Journal)
            ->where('tool_name', '~', self::LOOK_NAMES);
    }

    /**
     * Limits the turns to that of the newest call in the run of the call the query is about.
     */
    private static function newestTurnOfRun(Query\Builder $newest): void
    {
        $newest->from('driver_run_hook_calls as newest')
            ->select('newest.turn_id')
            ->whereColumn('newest.driver_run_id', 'driver_run_hook_calls.driver_run_id')
            ->orderByDesc('newest.number')
            ->limit(1);
    }

    /**
     * Whether the decision keeps the driver from going on as it requested.
     */
    private static function isRefusal(HookDecision $decision): bool
    {
        return $decision->isRefusal();
    }

    /**
     * Limits the finishes to the one of the tool call the query is about.
     */
    private static function finishOfSameCall(Query\Builder $finishes): void
    {
        $finishes->from('driver_run_hook_calls as finishes')
            ->whereColumn('finishes.driver_run_id', 'driver_run_hook_calls.driver_run_id')
            ->whereColumn('finishes.driver_call_id', 'driver_run_hook_calls.driver_call_id')
            ->where('finishes.event', HookType::ToolFinished->value);
    }

    /**
     * Limits the stops to those after the call, of the native child that made it.
     */
    private static function laterStopOfSameNative(Query\Builder $stops): void
    {
        $stops->from('driver_run_hook_calls as stops')
            ->whereColumn('stops.driver_run_id', 'driver_run_hook_calls.driver_run_id')
            ->whereColumn('stops.native_key', 'driver_run_hook_calls.native_key')
            ->whereColumn('stops.number', '>', 'driver_run_hook_calls.number')
            ->where('stops.event', HookType::NativeStopped->value);
    }

    /**
     * Limits the runs to the ended one that holds the call.
     */
    private static function endedRunOfCall(Query\Builder $runs): void
    {
        $runs->from('driver_runs')
            ->whereColumn('driver_runs.id', 'driver_run_hook_calls.driver_run_id')
            ->where('driver_runs.is_ended', true);
    }

    /**
     * Limits the requests to the newest one the agent of the run itself made for a tool, without those of its native
     * children; in the run of a native child every request is its own.
     */
    private static function newestRequestOfRun(Query\Builder $requests): void
    {
        $requests->from('driver_run_hook_calls as requests')
            ->select('requests.id')
            ->whereColumn('requests.driver_run_id', 'driver_runs.id')
            ->where('requests.event', HookType::ToolRequested->value)
            ->where(static fn (Query\Builder $own): Query\Builder => $own
                ->whereNull('requests.native_key')
                ->orWhereNotNull('driver_runs.host_run_id'))
            ->orderByDesc('requests.number')
            ->limit(1);
    }

    /**
     * Whether the call changes what shows of the agent: anything but using a tool, or a tool use that begins a turn by
     * itself, requests a native agent, or moves work to the background. A compaction has events of its own.
     */
    private static function changesWhatShows(DriverRun $run, HookCall $call): bool
    {
        if ($call->isOfCompaction()) {
            return false;
        }

        $isToolUse = $call->isOf(HookType::ToolRequested) || $call->isOf(HookType::ToolFinished);

        return ! $isToolUse
            || $run->wasChanged('current_turn_id')
            || $call->isNativeRequest()
            || $call->isMovedToBackground;
    }

    /**
     * Whether the agent itself may run what it requested: the states let it through, and no native agent requested it.
     */
    private function isAllowedToRun(HookCall $call): bool
    {
        return $this->isAllowedRequest() && ! $call->isNativeTool();
    }

    /**
     * Limits the query to a finish of the same call by the time.
     */
    private static function limitToFinishes(Query\Builder $calls, Carbon $time): void
    {
        self::finishOfSameCall($calls);

        $calls->where('finishes.created_at', '<=', $time);
    }

    /**
     * Limits the query to a later stop of the same native agent by the time.
     */
    private static function limitToStops(Query\Builder $calls, Carbon $time): void
    {
        self::laterStopOfSameNative($calls);

        $calls->where('stops.created_at', '<=', $time);
    }

    /**
     * Limits the query to the run of the call when it ended by the time.
     */
    private static function limitToEndedRuns(Query\Builder $runs, Carbon $time): void
    {
        self::endedRunOfCall($runs);

        $runs->where('driver_runs.updated_at', '<=', $time);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the calls to those nothing reads back: all of ended runs, and those a run that goes on is done with.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unused(Builder $query): void
    {
        $query->where(static fn (Builder $unused): Builder => $unused
            ->forEndedRuns()
            ->orWhere(self::isOfPastTurn(...)));
    }

    /**
     * Limits the calls to those of runs that ended: all but those of the few that go on, so no call looks up its run.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forEndedRuns(Builder $query): void
    {
        $query->whereNotIn('driver_run_id', DriverRun::query()->notEnded()->select('id'));
    }

    /**
     * Limits the calls to those before the newest turn of their run, without refusals and what is about a native agent.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forPastTurns(Builder $query): void
    {
        $query->whereNull('native_key')
            ->whereNull('dispatched_native_key')
            ->unrefused()
            ->whereNotIn('turn_id', self::newestTurnOfRun(...));
    }

    /**
     * Orders the calls newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('id');
    }

    /**
     * Limits the query to the calls numbered after the given number, in their order.
     *
     * @param  Builder<self>  $query
     * @param  int  $number
     */
    #[Scope]
    protected function after(Builder $query, int $number): void
    {
        $query->where('number', '>', $number)->orderBy('number');
    }

    /**
     * Limits the query to the calls about a tool of one of the types.
     *
     * @param  Builder<self>  $query
     * @param  list<ToolType>  $types
     */
    #[Scope]
    protected function forToolTypes(Builder $query, array $types): void
    {
        $query->whereIn('tool_type', $types);
    }

    /**
     * Limits the query to the calls that are no part of an answer in the subject: a tool of one of the types, a search or a
     * look in the journal, a prompt, or a message delivered elsewhere.
     *
     * @param  Builder<self>  $query
     * @param  string  $subject
     * @param  list<ToolType>  $workTypes
     */
    #[Scope]
    protected function beyondReplyIn(Builder $query, string $subject, array $workTypes): void
    {
        $query->where(static fn (Builder $call): Builder => $call->where('event', HookType::PromptSubmitted->value)
            ->orWhere('delivery_subject', '<>', $subject)
            ->orWhere(self::isLookInJournal(...))
            ->orWhere(self::isOfTool(?, $workTypes)));
    }

    /**
     * Limits the query to the prompts and the stops, which open and close a turn.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function turnBounds(Builder $query): void
    {
        $query->whereIn('event', [HookType::PromptSubmitted->value, HookType::StopRequested->value]);
    }

    /**
     * Limits the query to the prompts, each of which starts a turn.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function prompts(Builder $query): void
    {
        $query->where('event', HookType::PromptSubmitted->value);
    }

    /**
     * Limits the query to the calls whose stop the journal refused, in their order.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function refusedStops(Builder $query): void
    {
        $query->where('event', HookType::StopRequested->value)->whereNotNull('refusal')->orderBy('number');
    }

    /**
     * Limits the query to the calls made as the driver requested to use a tool, the newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function toolRequestsNewestFirst(Builder $query): void
    {
        $query->where('event', HookType::ToolRequested->value)->orderByDesc('number');
    }

    /**
     * Limits the query to the calls that report a native child's start or stop, the newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function nativeStartsAndStopsNewestFirst(Builder $query): void
    {
        $events = [HookType::NativeStarted->value, HookType::NativeStopped->value];

        $query->whereIn('event', $events)->orderByDesc('number');
    }

    /**
     * Limits the query to the calls made as the driver requested to use a tool or as a tool finished.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function toolRequestsAndFinishes(Builder $query): void
    {
        $query->whereIn('event', [HookType::ToolRequested->value, HookType::ToolFinished->value]);
    }

    /**
     * Limits the query to the turn's requests of the agent itself to use a tool of a server that never ended, of which
     * nothing says why.
     *
     * @param  Builder<self>  $query
     * @param  string  $turnId
     */
    #[Scope]
    protected function forServerToolsWithoutEnd(Builder $query, string $turnId): void
    {
        $query->where('event', HookType::ToolRequested->value)
            ->where('turn_id', $turnId)
            ->where('tool_name', 'like', 'mcp\\_\\_%')
            ->whereNotNull('driver_call_id')
            ->whereNull(['refusal', 'native_key'])
            ->where(static fn (Builder $open): Builder => $open
                ->whereNull('decision')
                ->orWhereNot('decision', HookDecision::Deny))
            ->whereNotExists(self::keepEndsOfTheCall(...));
    }

    /**
     * The finishes of the driver call of the row the outer query is at.
     */
    private static function keepEndsOfTheCall(Query\Builder $ends): void
    {
        $ends->from('driver_run_hook_calls as ends')
            ->whereColumn('ends.driver_run_id', 'driver_run_hook_calls.driver_run_id')
            ->whereColumn('ends.driver_call_id', 'driver_run_hook_calls.driver_call_id')
            ->where('ends.event', HookType::ToolFinished->value);
    }

    /**
     * Limits the query to the calls about the tool whose call the driver gave the id.
     *
     * @param  Builder<self>  $query
     * @param  string  $toolName
     * @param  string  $driverCallId
     */
    #[Scope]
    protected function withDriverCall(Builder $query, string $toolName, string $driverCallId): void
    {
        $query->where('tool_name', $toolName)->where('driver_call_id', $driverCallId);
    }

    /**
     * Limits the query to the calls about a tool call the driver gave one of the ids.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $driverCallIds
     */
    #[Scope]
    protected function withDriverCallIds(Builder $query, array $driverCallIds): void
    {
        $query->whereIn('driver_call_id', $driverCallIds);
    }

    /**
     * Limits the query to the calls made as a tool finished, the newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function toolFinishesNewestFirst(Builder $query): void
    {
        $query->where('event', HookType::ToolFinished->value)->orderByDesc('number');
    }

    /**
     * Limits the query to the calls of the journal tool, which a driver names with its own prefix.
     *
     * @param  Builder<self>  $query
     * @param  string  $toolName
     */
    #[Scope]
    protected function forJournalTool(Builder $query, string $toolName): void
    {
        $query->where(static fn (Builder $named): Builder => $named
            ->where('tool_name', $toolName)
            ->orWhere('tool_name', 'like', '%\\_\\_'.$toolName));
    }

    /**
     * Reads of each call only what it was and when, as its payload can be large.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withoutPayload(Builder $query): void
    {
        $query->select(['id', 'driver_run_id', 'number', 'event', 'refusal', 'turn_id', 'created_at']);
    }

    /**
     * Limits the query to the calls whose payload holds the id of a record.
     *
     * @param  Builder<self>  $query
     * @param  string  $recordId
     */
    #[Scope]
    protected function mentioning(Builder $query, string $recordId): void
    {
        $query->whereRaw('payload::text ilike ?', ["%{$recordId}%"]);
    }

    /**
     * Limits the query to the calls the journal did not refuse.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unrefused(Builder $query): void
    {
        $query->whereNull('refusal');
    }

    /**
     * Limits the query to the calls native children made, or that report their start or stop.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $keys
     */
    #[Scope]
    protected function byNatives(Builder $query, array $keys): void
    {
        $query->whereIn('native_key', $keys);
    }

    /**
     * Limits the query to the newest call of the event each of the native children made.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $keys
     * @param  HookType  $event
     */
    #[Scope]
    protected function newestOfNatives(Builder $query, array $keys, HookType $event): void
    {
        $query->byNatives($keys)
            ->where('event', $event->value)
            ->distinct('native_key')
            ->orderBy('native_key')
            ->orderByDesc('created_at')
            ->orderByDesc('number');
    }

    /**
     * Limits the query to the newest request for a tool of each of the runs, picked by the database run by run, so it
     * reads no other call of a long run.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $runIds
     */
    #[Scope]
    protected function newestToolRequestOfRuns(Builder $query, array $runIds): void
    {
        $query->whereIn('id', static fn (Query\Builder $runs): Query\Builder => $runs->from('driver_runs')
            ->selectSub(self::newestRequestOfRun(...), 'newest_request')
            ->whereIn('driver_runs.id', $runIds));
    }

    /**
     * Limits the query to the newest requests of each of the runs for a tool of these types, at most so many of each.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $runIds
     * @param  list<ToolType>  $types
     * @param  int  $limit
     */
    #[Scope]
    protected function newestToolRequestsOfEachRun(Builder $query, array $runIds, array $types, int $limit): void
    {
        $query->whereIn('id', self::selectNewestRequests(?, $runIds, $types, $limit));
    }

    /**
     * Limits the query to the requests whose tool still runs: let through, and not finished. One saved before its decision
     * was kept counts as let through.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function stillRunning(Builder $query): void
    {
        $query->unrefused()
            ->where(static fn (Builder $kept): Builder => $kept
                ->whereNull('decision')
                ->orWhereNotIn('decision', [HookDecision::Deny, HookDecision::Stop]))
            ->whereNotExists(self::finishOfSameCall(...));
    }

    /**
     * Limits the query to the requests that were over by the time: their tool finished, the native child that made them
     * stopped later, or their run ended.
     *
     * @param  Builder<self>  $query
     * @param  Carbon  $time
     */
    #[Scope]
    protected function overBy(Builder $query, Carbon $time): void
    {
        $query->where(static fn (Builder $over): Builder => $over
            ->whereExists(self::limitToFinishes(?, $time))
            ->orWhereExists(self::limitToStops(?, $time))
            ->orWhereExists(self::limitToEndedRuns(?, $time)));
    }

    /**
     * Limits the query to the calls of native children.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function byAnyNative(Builder $query): void
    {
        $query->whereNotNull('native_key');
    }

    /**
     * Limits the query to the requests of native children for a shell command in the period, whose command still runs
     * and has no process.
     *
     * @param  Builder<self>  $query
     * @param  Carbon  $from
     * @param  Carbon  $until
     */
    #[Scope]
    protected function unfollowedShellsOfNatives(Builder $query, Carbon $from, Carbon $until): void
    {
        $query->byAnyNative()
            ->where('tool_type', ToolType::Shell)
            ->where('event', HookType::ToolRequested->value)
            ->whereBetween('created_at', [$from, $until])
            ->stillRunning()
            ->whereNotExists(static fn (Query\Builder $processes): Query\Builder => $processes->from('processes')
                ->whereColumn('processes.run_id', 'driver_run_hook_calls.driver_run_id')
                ->whereColumn('processes.tool_call_id', 'driver_run_hook_calls.id'));
    }

    /**
     * Limits the query to the calls whose tool started one of the native children.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $keys
     */
    #[Scope]
    protected function dispatchingNatives(Builder $query, array $keys): void
    {
        $query->whereIn('dispatched_native_key', $keys);
    }

    /**
     * Limits the query to the requests to start a native child that is not known yet, the oldest first: those the
     * journal let through. One that finished may be among them, as Codex names no child in its answer.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function awaitingNative(Builder $query): void
    {
        $query->where('event', HookType::ToolRequested->value)
            ->where('tool_type', ToolType::Agent)
            ->whereNull('dispatched_native_key')
            ->whereIn('decision', [HookDecision::Allow, HookDecision::Neutral])
            ->orderBy('number');
    }

    /**
     * Selects the ids of the newest tool requests of each of the runs.
     *
     * @param  Query\Builder  $runs
     * @param  list<string>  $runIds
     * @param  list<ToolType>  $types
     * @param  int  $limit
     */
    private static function selectNewestRequests(Query\Builder $runs, array $runIds, array $types, int $limit): void
    {
        $runs->from('driver_runs')
            ->joinLateral(self::newestOfRun(?, $types, $limit), 'newest_requests')
            ->select('newest_requests.request_id')
            ->whereIn('driver_runs.id', $runIds);
    }

    /**
     * Selects the newest tool requests of the run joined to.
     *
     * @param  Query\Builder  $calls
     * @param  list<ToolType>  $types
     * @param  int  $limit
     */
    private static function newestOfRun(Query\Builder $calls, array $types, int $limit): void
    {
        $calls->from('driver_run_hook_calls', 'of_run')
            ->select('of_run.id as request_id')
            ->whereColumn('of_run.driver_run_id', 'driver_runs.id')
            ->where('of_run.event', HookType::ToolRequested)
            ->whereIn('of_run.tool_type', $types)
            ->orderByDesc('of_run.number')
            ->limit($limit);
    }
}
