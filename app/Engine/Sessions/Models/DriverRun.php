<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Models;

use App\Casts\OptionCast;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Drivers\Casts\DriverCast;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\Dto\HookToolUse;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ProviderHooksRegistry;
use App\Engine\Sessions\Dto\CreateDriverRun;
use App\Engine\Sessions\Dto\CreateDriverRunHookCall;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\Sessions\Events\FileChangesRecorded;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Sessions\Events\HookCallRefused;
use App\Engine\Sessions\Exceptions\DriverRunRefused;
use App\Engine\Sessions\Models\Concerns\Api\DriverRunRelationApi;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use App\Engine\Sessions\Resources\DriverRunResource;
use App\Engine\States\Enums\HookType;
use Carbon\CarbonInterface;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query;
use Illuminate\Support\Carbon;
use Override;
use PhpOption\Option;

/**
 * One start of an actor's program, named by the token its hooks call with: the engine's own root.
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
 * @property Option<string> $working_folder
 * @property bool $is_stop_requested
 * @property-read Collection<int, DriverRunFileChange> $fileChanges
 * @property-read int|null $file_changes_count
 * @property-read Collection<int, DriverRunFileChange> $fileChangesInOrder
 * @property-read int|null $file_changes_in_order_count
 * @property-read Collection<int, DriverRunHookCall> $hookCalls
 * @property-read int|null $hook_calls_count
 * @property-read Collection<int, DriverRunHookCall> $newestHookCalls
 * @property-read int|null $newest_hook_calls_count
 * @property-read Collection<int, DriverRunHookCall> $refusedStops
 * @property-read int|null $refused_stops_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> issuedToken(string $token)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> notEnded()
 * @method static \App\Engine\Domains\ModelQuery<static> openInFolders(list<string> $folders)
 * @method static \App\Engine\Domains\ModelQuery<static> openOfActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> openTurnsStartedBefore(\Carbon\CarbonInterface $started)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withSubject(string $subject)
 * @method static \App\Engine\Domains\ModelQuery<static> withSubjects(list<string> $subjects)
 * @method static \App\Engine\Domains\ModelQuery<static> withToken(string $token)
 * @method static \App\Engine\Domains\ModelQuery<static> working()
 *
 * @mixin \Eloquent
 */
#[Table('driver_runs')]
final class DriverRun extends RootModel
{
    use DriverRunRelationApi;

    protected $attributes = [
        'is_ended' => false,
        'is_stop_requested' => false,
    ];

    /**
     * @column driver class-string<\App\Engine\Drivers\Contracts\Driver>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'type' => DriverRunType::class,
            'driver' => DriverCast::class,
            'is_ended' => 'boolean',
            'is_stop_requested' => 'boolean',
            'working_folder' => OptionCast::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Creates the driver run on the driver with the hash of its token.
     *
     * @param  Actor  $actor
     * @param  CreateDriverRun  $data
     * @return self
     */
    public static function create(Actor $actor, CreateDriverRun $data): self
    {
        $run = new self();

        $run->fillFromData($data);

        $run->actor_id = $actor->getKey();

        $run->save();

        $run->raise(new DriverRunStarted($run->id, $run->actor_id, $run->subject, $run->type, $run->working_folder));

        return $run;
    }

    // ----------[ Mutations ]----------

    /**
     * Records the files the run's file watcher found changed.
     *
     * @param  list<FileChangeData>  $changes
     */
    public function recordFileChanges(array $changes): void
    {
        if ($changes === []) {
            return;
        }

        foreach ($changes as $change) {
            $this->createFileChange($change);
        }

        $this->raise(new FileChangesRecorded($this->id, $this->actor_id, $this->subject));
    }

    /**
     * Records one hook call of the run, after the ones it has, and raises the event for it; a terminal's program that
     * ends its session ends the run, as nothing else does.
     */
    public function listen(HookCall $call, HookResponse $response): DriverRunHookCall
    {
        $this->touch();

        $hookCall = $this->createHookCall(CreateDriverRunHookCall::of($call, $response));

        $this->raise(new HookCalled(
            $this->id,
            $this->actor_id,
            $this->subject,
            $call->event,
            $call->toolName,
            $call->shellCall,
            $call->toolSummary,
            $call->toolUseId(),
            $call->responseText(),
            $this->working_folder,
        ));

        foreach ($response->refusal() as $reason) {
            $toolUseId = $this->toolUseOf($hookCall->payload)->toolUseId;

            $this->raise(new HookCallRefused($this->id, $this->actor_id, $this->subject, $toolUseId, $reason));
        }

        $isTerminalEnd = $this->type->is(DriverRunType::Terminal) && $call->isOf(HookType::SessionEnded);

        if ($isTerminalEnd) {
            $this->end();
        }

        return $hookCall;
    }

    /**
     * Ends the run: its token stops working, and its hook calls stay for what the agent did to be read.
     */
    public function end(): void
    {
        $this->is_ended = true;

        $this->save();

        $this->raise(new DriverRunEnded($this->id, $this->actor_id, $this->subject));
    }

    /**
     * Asks the run's program to stop its turn; a run that has ended has no turn to stop.
     */
    public function requestStop(): void
    {
        $this->assertOpen();

        $this->is_stop_requested = true;

        $this->save();

        $this->raise(new DriverRunStopRequested($this->id, $this->actor_id, $this->subject));
    }

    // ----------[ Getters ]----------

    /**
     * Whether a turn of the program runs now: its newest hook call is a prompt, a tool or a stop it refused, and no
     * stop ended it since.
     */
    public function isTurnOpen(): bool
    {
        return $this->firstNewestHookCall()->map(self::isTurnCall(...))->getOrElse(false);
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
        $requests = $this->getNewestToolRequests($types, $limit);
        $finishes = $this->getNewestToolFinishes($types, $limit);

        return $this->matchedCalls($requests->map->asResource()->all(), $finishes->map->asResource()->all());
    }

    /**
     * What the agent wrote each time it wanted to stop and the journal kept it working, in order.
     *
     * @return list<string>
     */
    public function textsOfRefusedStops(): array
    {
        return $this->allRefusedStops()
            ->map(static fn (DriverRunHookCall $stop): string => $stop->asResource()->closingWords()->getOrElse(''))
            ->values()
            ->all();
    }

    /**
     * The paths of the files the run changed, each once in the order it was first changed: relative to the run's
     * working folder, and whole for a file outside it.
     *
     * @return list<string>
     */
    public function changedFilePaths(): array
    {
        $folder = $this->working_folder->map(self::folderPrefixOf(...))->getOrElse('');
        $paths = $this->allFileChangesInOrder()->pluck('path')->unique()->values()->all();

        return array_map(static fn (string $path): string => self::pathWithin($folder, $path), $paths);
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
     * The key of the account provider whose program the run is on.
     */
    public function providerKey(): string
    {
        $provider = $this->driver::provider();

        return new $provider()->key();
    }

    /**
     * What a hook payload of the run says about a tool, read by the program the run is on.
     *
     * @param  array<string, mixed>  $payload
     * @return HookToolUse
     */
    public function toolUseOf(array $payload): HookToolUse
    {
        return Container::getInstance()->make(ProviderHooksRegistry::class)->ofDriver($this->driver)->toolUseOf($payload);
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
     * The newest files the run changed, at most the limit, the newest first.
     *
     * @param  int  $limit
     * @return HasMany<DriverRunFileChange, $this>
     */
    public function newestFileChanges(int $limit): HasMany
    {
        return $this->fileChanges()->newestFirst()->limit($limit);
    }

    /**
     * The hook calls the run's program made.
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
     * The newest requests for a tool of these types, at most the limit, the newest first.
     *
     * @param  list<ToolType>  $types
     * @param  int  $limit
     * @return HasMany<DriverRunHookCall, $this>
     */
    public function newestToolRequests(array $types, int $limit): HasMany
    {
        return $this->hookCalls()->toolRequestsNewestFirst()->ofToolTypes($types)->limit($limit);
    }

    /**
     * The newest calls of a finished tool of these types, at most the limit, the newest first.
     *
     * @param  list<ToolType>  $types
     * @param  int  $limit
     * @return HasMany<DriverRunHookCall, $this>
     */
    public function newestToolFinishes(array $types, int $limit): HasMany
    {
        return $this->hookCalls()->toolFinishesNewestFirst()->ofToolTypes($types)->limit($limit);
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

    // ----------[ Internals ]----------

    /**
     * The folder with one slash at its end.
     */
    private static function folderPrefixOf(string $folder): string
    {
        return rtrim($folder, '/').'/';
    }

    /**
     * The path relative to the folder when it lies inside it, else whole.
     */
    private static function pathWithin(string $folder, string $path): string
    {
        $isInsideFolder = $folder !== '' && str_starts_with($path, $folder);

        if ($isInsideFolder) {
            return substr($path, strlen($folder));
        }

        return $path;
    }

    /**
     * Each tool request with what its tool answered when it finished, matched by the tool call's id.
     *
     * @param  array<int, DriverRunHookCallResource>  $requests
     * @param  array<int, DriverRunHookCallResource>  $finishes
     * @return list<DriverRunToolCall>
     */
    private function matchedCalls(array $requests, array $finishes): array
    {
        $finishesById = [];

        foreach ($finishes as $finish) {
            $toolUse = $this->toolUseOf($finish->payload);

            foreach ($toolUse->toolUseId as $id) {
                $finishesById[$id] = $toolUse;
            }
        }

        $calls = [];

        foreach ($requests as $request) {
            $toolUse = $this->toolUseOf($request->payload);

            $finish = $toolUse->toolUseId->flatMap(
                static fn (string $id): Option => Option::fromArraysValue($finishesById, $id),
            );

            $calls[] = DriverRunToolCall::from([
                'request' => $request,
                'input' => $toolUse->input,
                'output' => $finish->map(static fn (HookToolUse $finished): string => $finished->output),
                'printed' => $finish->flatMap(static fn (HookToolUse $finished): Option => $finished->printed),
                'workingFolder' => $this->working_folder,
            ]);
        }

        return $calls;
    }

    // ----------[ Queries ]----------

    /**
     * The hash a run's token is stored as.
     */
    public static function hashOf(string $token): string
    {
        return hash('sha256', $token);
    }

    // ----------[ Scopes ]----------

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
     * Limits the runs to those whose turn runs now: the newest run of its subject, not ended, of an actor that is
     * online. A run a lost worker left open is none of these once its agent is offline or runs again.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function working(Builder $query): void
    {
        $query->where('is_ended', false)->whereNotExists(
            static fn (Query\Builder $newer) => $newer->from('driver_runs as newer')->whereColumn('newer.subject', 'driver_runs.subject')->whereColumn('newer.id', '>', 'driver_runs.id'),
        )->whereExists(
            static fn (Query\Builder $presence) => $presence->from('actor_presences')->whereColumn('actor_presences.actor_id', 'driver_runs.actor_id')->where('is_online', true),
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
        $query->where('type', DriverRunType::Turn)->where('is_ended', false)->where('created_at', '<', $started);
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
        $query->where('actor_id', $actorId)->where('is_ended', false);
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
     * Limits the runs to those that have not ended and work in one of the folders.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $folders
     */
    #[Scope]
    protected function openInFolders(Builder $query, array $folders): void
    {
        $query->whereIn('working_folder', $folders)->where('is_ended', false);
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
     * The run, open or ended, whose token this is: a command the run started in the background reports with it after
     * the run ended.
     *
     * @param  Builder<self>  $query
     * @param  string  $token
     */
    #[Scope]
    protected function issuedToken(Builder $query, string $token): void
    {
        $query->where('token_hash', self::hashOf($token));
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
        $query->where('token_hash', self::hashOf($token))->where('is_ended', false);
    }

    /**
     * Whether the hook call leaves a turn open.
     */
    private static function isTurnCall(DriverRunHookCall $call): bool
    {
        $event = HookType::from($call->event);
        $isRefusedStop = $event->is(HookType::StopRequested) && $call->refusal->isDefined();

        return $isRefusedStop || $event->isOneOf(HookType::PromptSubmitted, HookType::ToolRequested, HookType::ToolFinished);
    }
}
