<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

use App\Engine\Domains\Contracts\ResourceApi;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use Carbon\CarbonInterface;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The way into the driver runs from outside the engine: the runs that work for one subject, and the tool calls and
 * file changes they hold, the newest first.
 *
 * @extends ResourceApi<DriverRunContract, DriverRunFilters>
 */
#[Scoped]
#[Bind(Sessions\DriverRunStore::class)]
interface DriverRunStore extends ResourceApi
{
    /**
     * The most tool calls one read gives.
     */
    public const int TOOL_CALLS_LIMIT = 50;

    /**
     * The newest tools of the types the runs used, such as the commands they ran, the newest first, each with how it
     * finished.
     *
     * @param  DriverRunFilters  $runs
     * @param  list<ToolType>  $types
     * @param  int  $limit  the most tools it gives
     * @return list<DriverRunToolCall>
     */
    public function toolCallsOf(DriverRunFilters $runs, array $types, int $limit = self::TOOL_CALLS_LIMIT): array;

    /**
     * The one tool of the types a run among them used in the request, however long ago; none for a request of another
     * run.
     *
     * @param  DriverRunFilters  $runs
     * @param  list<ToolType>  $types
     * @param  string  $requestId
     * @return Option<DriverRunToolCall>
     */
    public function toolCallOf(DriverRunFilters $runs, array $types, string $requestId): Option;

    /**
     * The newest files the runs changed, the newest first.
     *
     * @param  DriverRunFilters  $runs
     * @return list<DriverRunFileChangeResource>
     */
    public function fileChangesOf(DriverRunFilters $runs): array;

    /**
     * One file a run among them changed; none for a change of another run.
     *
     * @param  DriverRunFilters  $runs
     * @param  string  $changeId
     * @return Option<DriverRunFileChangeResource>
     */
    public function fileChangeOf(DriverRunFilters $runs, string $changeId): Option;

    /**
     * The files the first of the runs changed, relative to its folder; none without a run.
     *
     * @param  DriverRunFilters  $runs
     * @return list<string>
     */
    public function changedFilesOf(DriverRunFilters $runs): array;

    /**
     * The paths the runs changed, each once, relative to the folder a run worked in; those the journal still keeps.
     *
     * @param  DriverRunFilters  $runs
     * @return list<string>
     */
    public function changedPathsOf(DriverRunFilters $runs): array;

    /**
     * Whether one of the runs changed a file, as far as the journal still keeps the change.
     */
    public function fileChangeExists(DriverRunFilters $runs): bool;

    /**
     * The sort of tool the agent of each of the runs uses now, by the run: its newest one, while that still runs. A run
     * whose agent uses none is left out.
     *
     * @param  list<string>  $runIds
     * @return array<string, ToolType>
     */
    public function currentToolsOf(array $runIds): array;

    /**
     * The paths of files created by the actor or its native children since the given time, if known.
     *
     * @param  string  $actorId
     * @param  string  $name
     * @param  Option<string>  $since  the start of the current session
     * @return list<string>
     */
    public function createdFilesNamed(string $actorId, string $name, Option $since = new None()): array;

    /**
     * When the newest turn of the run began, in whole seconds as the records of the journal keep their time.
     */
    public function startOfTurn(string $runId): CarbonInterface;

    /**
     * What the agent wrote at the stop of its turn the journal refused last, when nothing came after it in the turn; none
     * otherwise.
     *
     * @param  RunOrigin  $origin
     * @return Option<string>
     */
    public function wordsOfRefusedStop(RunOrigin $origin): Option;

    /**
     * Why the journal refused the newest stop of the run since its newest prompt; none when it refused none since.
     *
     * @param  RunOrigin  $origin
     * @return Option<string>
     */
    public function newestRefusalOf(RunOrigin $origin): Option;

    /**
     * How many stops of the run the journal refused since its newest prompt.
     */
    public function refusedStopCount(RunOrigin $origin): int;

    /**
     * The prompt that started the newest turn of the run; none when the journal never saw one.
     *
     * @param  RunOrigin  $origin
     * @return Option<DriverRunHookCallResource>
     */
    public function newestPromptOf(RunOrigin $origin): Option;

    /**
     * The id of the saved request a tool finish answers: the run's one request of that tool with the driver's id, let
     * through, and finished once; none for a missing, reused or older id.
     *
     * @param  HookCalled  $call
     * @return Option<string>
     */
    public function requestFor(HookCalled $call): Option;

    /**
     * The paths changed from the time on, each once, by the actor whose run changed them.
     *
     * @param  CarbonInterface  $since
     * @return array<string, list<string>>
     */
    public function changedPathsSince(CarbonInterface $since): array;
}
