<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Domains\Contracts\ResourceStore;
use App\Engine\Drivers\Contracts\HookLog;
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
use App\Engine\Shell\Models\Process;
use Carbon\CarbonInterface;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Collection;
use Override;

/**
 * The way into the driver runs from outside the engine: the runs that work for one subject, and the tool calls and
 * file changes they hold, the newest first.
 */
final readonly class DriverRunStore implements Contracts\DriverRunStore, HookLog, ResourceStore
{
    /**
     * The most runs, tool calls and file changes one read gives.
     */
    private const int READ_LIMIT = 50;

    public function __construct(private ConnectionInterface $database) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toolCallsOfTypes(string $subject, array $types): array
    {
        return self::toolCallsAmong(self::runsOf($subject), $types);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toolCallsOfActor(string $actorId, string $subject): array
    {
        return self::toolCallsAmong(self::runsOfActor($actorId, $subject), ToolType::cases());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toolCallOfActor(string $actorId, string $subject, string $requestId): Option
    {
        return DriverRun::query()->forOrigin($actorId, $subject)->withHookCall($requestId)->option()
            ->flatMap(static fn (DriverRun $run): Option => $run->toolCallOfRequest(ToolType::cases(), $requestId));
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
    public function fileChangesOfActor(string $actorId, string $subject): array
    {
        return self::fileChangesAmong(self::runsOfActor($actorId, $subject));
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
    public function toolCallOf(string $subject, array $types, string $requestId): Option
    {
        $run = DriverRun::query()->withSubject($subject)->withHookCall($requestId)->option();

        return $run->flatMap(static fn (DriverRun $found): Option => $found->toolCallOfRequest($types, $requestId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileChangesOf(string $subject): array
    {
        return self::fileChangesAmong(self::runsOf($subject));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileChangesOfRun(string $runId): array
    {
        $runs = DriverRun::query()->whereKey($runId)->get();

        return self::fileChangesAmong($runs);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileChangeOf(string $subject, string $changeId): Option
    {
        $runs = DriverRun::query()->withSubject($subject);
        $change = DriverRunFileChange::queryUnder($runs)->byAgentItself()->whereKey($changeId)->option();

        return $change->map(
            static fn (DriverRunFileChange $found): DriverRunFileChangeResource => $found->asResource(),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function originOfProcess(string $processId): Option
    {
        return self::runOfProcess($processId)
            ->map(static fn (DriverRun $run): RunOrigin => $run->origin());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startOf(string $runId): CarbonInterface
    {
        return DriverRun::query()->findOrFail($runId)->created_at;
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
            ->getOrCall(fn (): CarbonInterface => $this->startOf($runId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hasActiveRunIn(string $actorId, string $subject): bool
    {
        return DriverRun::query()->forOrigin($actorId, $subject)->notEnded()->exists();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function workingRunOf(string $subject): Option
    {
        return DriverRun::query()->withSubject($subject)->working()->option();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openRunWithToken(string $token): Option
    {
        return DriverRun::query()->withToken($token)->option();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function callsAfter(string $token, int $number): array
    {
        return $this->openRunWithToken($token)->map(self::callsOf(?, $number))->getOrElse([]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function runWithToken(string $token): Option
    {
        return DriverRun::query()->issuedToken($token)->option();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openRunOfActor(string $actorId): Option
    {
        return DriverRun::query()->openOfActor($actorId)->newestFirst()->option();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function contextPercentOf(array $actorIds): Option
    {
        $run = DriverRun::query()->forActors($actorIds)->holdingContext()->reportingContext()->newestFirst()->option();

        return $run->flatMap(static fn (DriverRun $found): Option => $found->context_percent);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function contextWindowOf(string $actorId): Option
    {
        $run = DriverRun::query()->forActors([$actorId])->whereNotNull('context_window')->newestFirst()->option();

        return $run->flatMap(static fn (DriverRun $found): Option => $found->context_window);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function newestRunOf(string $actorId, string|null $subject = null): Option
    {
        $query = DriverRun::query()->forActors([$actorId])->newestFirst();

        if ($subject !== null) {
            $query->withSubject($subject);
        }

        return $query->option();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function newestRunsOf(array $actorIds, array $subjects): array
    {
        $runs = [];

        if ($actorIds === [] || $subjects === []) {
            return $runs;
        }

        foreach (DriverRun::query()->newestOfEach($actorIds, $subjects)->get() as $run) {
            $runs[$run->actor_id][$run->subject] = $run;
        }

        return $runs;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function firstTerminalRunForSubjects(array $subjects, CarbonInterface $since): Option
    {
        return DriverRun::query()->withSubjects($subjects)->inTerminalSince($since)->oldest('id')->option();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function originOfCall(string $callId): Option
    {
        return DriverRun::query()->withHookCall($callId)->option()->orElse(self::runOfProcess($callId))
            ->map(static fn (DriverRun $run): RunOrigin => $run->origin());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isRunOf(RunOrigin $origin): bool
    {
        return DriverRun::query()->whereKey($origin->runId)->forOrigin($origin->actorId, $origin->subject)->exists();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isRunOfActor(string $runId, string $actorId): bool
    {
        return DriverRun::query()->whereKey($runId)->forActors([$actorId])->exists();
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
    public function newestPromptOf(RunOrigin $origin): Option
    {
        return DriverRun::findById($origin->runId)
            ->flatMap(static fn (DriverRun $run): Option => $run->newestPrompt())
            ->map(static fn (DriverRunHookCall $prompt): DriverRunHookCallResource => $prompt->asResource());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isUnstoppedRun(RunOrigin $origin): bool
    {
        return DriverRun::query()
            ->whereKey($origin->runId)
            ->forOrigin($origin->actorId, $origin->subject)
            ->notStopRequested()
            ->exists();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function newestOriginOf(string $actorId, string $subject): Option
    {
        return $this->newestRunOf($actorId, $subject)
            ->map(static fn (DriverRun $run): RunOrigin => $run->origin());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function active(RunOrigin $origin): Option
    {
        return DriverRun::query()
            ->whereKey($origin->runId)
            ->forOrigin($origin->actorId, $origin->subject)
            ->active()
            ->lockForUpdate()
            ->option();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function requestFor(HookCalled $call): Option
    {
        return $this->database->transaction(static function () use ($call): Option {
            $lockedRun = DriverRun::query()
                ->whereKey($call->runId)
                ->forOrigin($call->actorId, $call->subject)
                ->lockForUpdate()
                ->option();

            foreach ($lockedRun as $run) {
                return $run->requestIdFinishedBy($call);
            }

            return None::create();
        });
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function changedFilesOfActor(string $actorId): array
    {
        $openRun = DriverRun::query()->openOfActor($actorId)->newestFirst()->option();

        return $openRun->map(static fn (DriverRun $run): array => RunFiles::of($run)->changedPaths())->getOrElse([]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function changedPathsOfActor(string $actorId): array
    {
        $runs = DriverRun::query()->forActors([$actorId]);

        return DriverRunFileChange::queryUnder($runs)->distinct()->pluck('path')->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function changedPathsSince(CarbonInterface $since): array
    {
        $changes = DriverRunFileChange::queryUnder(DriverRun::query())->madeSince($since)
            ->distinct()
            ->toBase()
            ->get(['driver_run_id', 'path']);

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
     * Whether a run that has not ended works in one of the folders.
     *
     * @param  list<string>  $folders
     * @return bool
     */
    public function hasOpenRunIn(array $folders): bool
    {
        return DriverRun::query()->openInFolders($folders)->exists();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorIdsWithOpenRun(): array
    {
        return DriverRun::query()->notEnded()->pluck('actor_id')->unique()->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function workingActorIds(): array
    {
        return DriverRun::query()->inTurn()->pluck('actor_id')->unique()->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function workingActorsOf(array $subjects): array
    {
        return DriverRun::query()->withSubjects($subjects)->working()->pluck('actor_id', 'subject')->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function workingSubjectsOf(array $subjects): array
    {
        return DriverRun::query()->withSubjects($subjects)->working()->pluck('subject')->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function connectedSubjectsOf(array $subjects): array
    {
        return DriverRun::query()->withSubjects($subjects)->notEnded()->pluck('subject')->values()->all();
    }

    /**
     * The runs of the subject, the newest first.
     *
     * @param  string  $subject
     * @return Collection<int, DriverRun>
     */
    private static function runsOf(string $subject): Collection
    {
        return DriverRun::query()->withSubject($subject)->newestFirst()->limit(self::READ_LIMIT)->get();
    }

    /**
     * The runs of the actor for the subject, the newest first.
     *
     * @param  string  $actorId
     * @param  string  $subject
     * @return Collection<int, DriverRun>
     */
    private static function runsOfActor(string $actorId, string $subject): Collection
    {
        return DriverRun::query()->forOrigin($actorId, $subject)->newestFirst()->limit(self::READ_LIMIT)->get();
    }

    /**
     * The newest tools of the types the runs used.
     *
     * @param  Collection<int, DriverRun>  $runs
     * @param  list<ToolType>  $types
     * @return list<DriverRunToolCall>
     */
    private static function toolCallsAmong(Collection $runs, array $types): array
    {
        $calls = [];

        foreach ($runs as $run) {
            $calls = [...$calls, ...$run->toolCallsOfTypes($types, self::READ_LIMIT - count($calls))];

            if (count($calls) >= self::READ_LIMIT) {
                break;
            }
        }

        return $calls;
    }

    /**
     * The newest files the runs changed.
     *
     * @param  Collection<int, DriverRun>  $runs
     * @return list<DriverRunFileChangeResource>
     */
    private static function fileChangesAmong(Collection $runs): array
    {
        $changes = [];

        foreach ($runs as $run) {
            $changes = [...$changes, ...RunFiles::of($run)->newestInProject(self::READ_LIMIT - count($changes))];

            if (count($changes) >= self::READ_LIMIT) {
                break;
            }
        }

        return $changes;
    }

    /**
     * The hook calls the run recorded after the one with the number.
     *
     * @param  DriverRun  $run
     * @param  int  $number
     * @return list<DriverRunHookCallResource>
     */
    private static function callsOf(DriverRun $run, int $number): array
    {
        return $run->getHookCallsAfter($number)->map->asResource()->values()->all();
    }

    /**
     * The run the process ran in; none for work of the journal itself, or a process that is gone.
     *
     * @param  string  $processId
     * @return Option<DriverRun>
     */
    private static function runOfProcess(string $processId): Option
    {
        return Process::query()->withoutOutput()->whereKey($processId)->option()
            ->flatMap(static fn (Process $process): Option => $process->run_id)
            ->flatMap(DriverRun::findById(...));
    }
}
