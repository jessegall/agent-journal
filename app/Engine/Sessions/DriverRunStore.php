<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunFileChange;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use App\Engine\Sessions\Resources\DriverRunResource;
use Carbon\CarbonInterface;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;
use Override;

/**
 * The way into the driver runs from outside the engine: the runs that work for one subject, and the tool calls and
 * file changes they hold, the newest first.
 */
#[Scoped]
#[ReadsWholeTable(
    'the files changed since a time, in the order of their runs, for a plugin run that starts now and then',
    ['driver_run_file_changes'],
)]
final readonly class DriverRunStore implements Contracts\DriverRunStore
{
    /**
     * @use AccessesResources<DriverRun, DriverRunResource, DriverRunFilters>
     */
    use AccessesResources;

    /**
     * The most runs, tool calls and file changes one read gives.
     */
    private const int READ_LIMIT = 50;

    /**
     * The most changes read to find the newest ones to show, as some of them lie outside the project.
     */
    private const int FILE_CHANGES_LOOKED_AT_LIMIT = 200;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toolCallsOf(DriverRunFilters $runs, array $types, int $limit = self::TOOL_CALLS_LIMIT): array
    {
        return self::toolCallsAmong(self::newestAmong($runs), $types, $limit);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toolCallOf(DriverRunFilters $runs, array $types, string $requestId): Option
    {
        $found = $runs->applyTo(DriverRun::query()->withHookCall($requestId))->option();

        return $found
            ->flatMap(static fn (DriverRun $run): Option => $run->toolCallOfRequest($types, $requestId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileChangesOf(DriverRunFilters $runs): array
    {
        return self::fileChangesAmong(self::newestAmong($runs));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileChangeOf(DriverRunFilters $runs, string $changeId): Option
    {
        return DriverRunFileChange::queryUnder($runs->applyTo(DriverRun::query()))
            ->byAgentItself()
            ->whereKey($changeId)
            ->option()
            ->map(static fn (DriverRunFileChange $found): DriverRunFileChangeResource => $found->asResource());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function changedFilesOf(DriverRunFilters $runs): array
    {
        return $runs->applyTo(DriverRun::query())->option()
            ->map(static fn (DriverRun $run): array => RunFiles::of($run)->changedPaths())
            ->getOrElse([]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function changedPathsOf(DriverRunFilters $runs): array
    {
        $changes = DriverRunFileChange::queryUnder(DriverRun::query())->forRuns($runs->applyTo(DriverRun::query()));

        return $changes->distinct()->pluck('path')->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileChangeExists(DriverRunFilters $runs): bool
    {
        return DriverRunFileChange::queryUnder(DriverRun::query())
            ->forRuns($runs->applyTo(DriverRun::query()))
            ->exists();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function currentToolsOf(array $runIds): array
    {
        return DriverRunHookCall::queryUnder(DriverRun::query())
            ->newestToolRequestOfRuns($runIds)
            ->stillRunning()
            ->pluck('tool_type', 'driver_run_id')
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createdFilesNamed(string $actorId, string $name, Option $since = new None()): array
    {
        $runs = DriverRun::query()->forActors([$actorId]);
        $changes = DriverRunFileChange::queryUnder($runs)->createdUnderName($name, $since);
        $paths = $changes->pluck('path')->all();

        return array_values(array_filter($paths, is_string(...)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startOfTurn(string $runId): CarbonInterface
    {
        $calls = DriverRunHookCall::queryUnder(DriverRun::query()->whereKey($runId));
        $latestTurn = (clone $calls)->whereNotNull('turn_id')->latest('number')->limit(1)->select('turn_id');
        $firstCall = $calls->where('turn_id', $latestTurn)->oldest('number')->option();

        return $firstCall
            ->flatMap(static fn (DriverRunHookCall $call): Option => Option::fromValue($call->created_at))
            ->getOrCall(static fn (): CarbonInterface => DriverRun::query()->findOrFail($runId)->created_at);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function wordsOfRefusedStop(RunOrigin $origin): Option
    {
        return DriverRun::findById($origin->runId)
            ->flatMap(static fn (DriverRun $run): Option => $run->firstNewestTurnBound())
            ->filter(static fn (DriverRunHookCall $bound): bool => $bound->refusal->isDefined())
            ->flatMap(static fn (DriverRunHookCall $bound): Option => $bound->asResource()->closingWords());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function newestRefusalOf(RunOrigin $origin): Option
    {
        return DriverRun::findById($origin->runId)
            ->flatMap(static fn (DriverRun $run): Option => $run->turn()->newestRefusal());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function refusedStopCount(RunOrigin $origin): int
    {
        return DriverRun::findById($origin->runId)
            ->map(static fn (DriverRun $run): int => $run->turn()->refusedStopCount())
            ->getOrElse(0);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function newestPromptOf(RunOrigin $origin): Option
    {
        return DriverRun::findById($origin->runId)
            ->flatMap(static fn (DriverRun $run): Option => $run->turn()->newestPrompt())
            ->map(static fn (DriverRunHookCall $prompt): DriverRunHookCallResource => $prompt->asResource());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function requestFor(HookCalled $call): Option
    {
        return DriverRun::query()
            ->whereKey($call->runId)
            ->forOrigin($call->actorId, $call->subject)
            ->option()
            ->flatMap(static fn (DriverRun $run): Option => $run->requestIdFinishedBy($call));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function changedPathsSince(CarbonInterface $since): array
    {
        $changes = DriverRunFileChange::queryUnder(DriverRun::query())->madeSince($since)
            ->distinct()
            ->select(['driver_run_id', 'path'])
            ->orderBy('driver_run_id')
            ->orderBy('path')
            ->inParts()
            ->collect();

        $actorIds = DriverRun::query()
            ->whereKey($changes->pluck('driver_run_id')->unique()->all())
            ->pluck('actor_id', 'id');

        $paths = [];

        foreach ($changes as $change) {
            $paths[$actorIds[$change->driver_run_id]][$change->path] = $change->path;
        }

        return array_map(array_values(...), $paths);
    }

    /**
     * The newest of the runs.
     *
     * @param  DriverRunFilters  $runs
     * @return Collection<string, DriverRun>
     */
    private static function newestAmong(DriverRunFilters $runs): Collection
    {
        return $runs->limit(self::READ_LIMIT)->recordsOf(DriverRun::query());
    }

    /**
     * The newest tools of the types the runs used. The newest run mostly has enough of them, so the others are read only
     * when it has not, all at once.
     *
     * @param  Collection<string, DriverRun>  $runs
     * @param  list<ToolType>  $types
     * @param  int  $limit
     * @return list<DriverRunToolCall>
     */
    private static function toolCallsAmong(Collection $runs, array $types, int $limit): array
    {
        $newest = Option::fromValue($runs->first());

        $calls = $newest->map(
            static fn (DriverRun $run): array => $run->toolCallsOfTypes($types, $limit),
        )->getOrElse([]);

        $earlier = $runs->skip(1);

        if ($earlier->isEmpty() || count($calls) >= $limit) {
            return $calls;
        }

        return [...$calls, ...self::toolCallsOfEach($earlier, $types, $limit - count($calls))];
    }

    /**
     * The newest tools of the types over all the runs, those of the first run first, in two reads however many runs there
     * are.
     *
     * @param  Collection<string, DriverRun>  $runs
     * @param  list<ToolType>  $types
     * @param  int  $limit
     * @return list<DriverRunToolCall>
     */
    private static function toolCallsOfEach(Collection $runs, array $types, int $limit): array
    {
        $runIds = $runs->keys()->values()->all();
        $ofRuns = DriverRunHookCall::queryUnder(DriverRun::query()->whereKey($runIds));

        $requests = $ofRuns->clone()
            ->newestToolRequestsOfEachRun($runIds, $types, $limit)
            ->inOrderOf('driver_run_id', $runIds)
            ->toolRequestsNewestFirst()
            ->limit($limit)
            ->get();

        $driverCallIds = $requests
            ->flatMap(static fn (DriverRunHookCall $request): array => [...$request->driver_call_id])
            ->unique()
            ->values()
            ->all();

        $sameCalls = $ofRuns
            ->withDriverCallIds($driverCallIds)
            ->toolRequestsAndFinishes()
            ->get()
            ->groupBy('driver_run_id');

        $calls = [];

        foreach ($requests->groupBy('driver_run_id') as $runId => $ofRun) {
            $found = $sameCalls->get($runId, new Collection());

            array_push($calls, ...$runs[$runId]->toolCallsIn($ofRun, $found->values()->all()));
        }

        return $calls;
    }

    /**
     * The newest files the runs changed.
     *
     * @param  Collection<string, DriverRun>  $runs
     * @return list<DriverRunFileChangeResource>
     */
    private static function fileChangesAmong(Collection $runs): array
    {
        if ($runs->isEmpty()) {
            return [];
        }

        $runIds = $runs->keys()->values()->all();

        $found = DriverRunFileChange::queryUnder(DriverRun::query()->whereKey($runIds))
            ->byAgentItself()
            ->inOrderOf('driver_run_id', $runIds)
            ->newestFirst()
            ->limit(self::FILE_CHANGES_LOOKED_AT_LIMIT)
            ->get();

        $changes = [];

        foreach ($found->groupBy('driver_run_id') as $runId => $ofRun) {
            array_push($changes, ...RunFiles::of($runs[$runId])->inProjectStill($ofRun));
        }

        return array_slice($changes, 0, self::READ_LIMIT);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    private function records(): ModelQuery
    {
        return DriverRun::query();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    private function unfiltered(): DriverRunFilters
    {
        return DriverRunFilters::all();
    }
}
