<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Domains\Contracts\ResourceStore;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunFileChange;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use App\Engine\Shell\Models\Process;
use Carbon\CarbonInterface;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Collection;

/**
 * The way into the driver runs from outside the engine: the runs that work for one subject, and the tool calls and
 * file changes they hold, the newest first.
 */
final readonly class DriverRunStore implements ResourceStore
{
    /**
     * The most runs, tool calls and file changes one read gives.
     */
    private const int READ_LIMIT = 50;

    public function __construct(private ConnectionInterface $database) {}

    /**
     * The tools of the types the runs of the subject used, such as the commands they ran, the newest first, each with
     * how it finished.
     *
     * @param  string  $subject
     * @param  list<ToolType>  $types
     * @return list<DriverRunToolCall>
     */
    public function toolCallsOfTypes(string $subject, array $types): array
    {
        $runs = self::runsOf($subject);
        $calls = $runs->flatMap(static fn (DriverRun $run): array => $run->toolCallsOfTypes($types, self::READ_LIMIT));

        return $calls->take(self::READ_LIMIT)->values()->all();
    }

    /**
     * One tool call of the given types among the newest of the subject's runs; none for one that is not among them.
     *
     * @param  string  $subject
     * @param  list<ToolType>  $types
     * @param  string  $requestId
     * @return Option<DriverRunToolCall>
     */
    public function toolCallOf(string $subject, array $types, string $requestId): Option
    {
        $runs = DriverRun::query()->withSubject($subject)->newestFirst()->limit(self::READ_LIMIT)->get();
        $calls = $runs->flatMap(static fn (DriverRun $run): array => $run->toolCallsOfTypes($types, self::READ_LIMIT));

        return Option::fromValue(
            $calls->first(static fn (DriverRunToolCall $call): bool => $call->request->id === $requestId),
        );
    }

    /**
     * The files the runs of the subject changed, the newest first.
     *
     * @param  string  $subject
     * @return list<DriverRunFileChangeResource>
     */
    public function fileChangesOf(string $subject): array
    {
        $changes = self::runsOf($subject)->flatMap->getNewestFileChanges(self::READ_LIMIT);

        return $changes->take(self::READ_LIMIT)->map->asResource()->values()->all();
    }

    /**
     * One file change among the newest of the subject's runs; none for one that is not among them.
     *
     * @param  string  $subject
     * @param  string  $changeId
     * @return Option<DriverRunFileChangeResource>
     */
    public function fileChangeOf(string $subject, string $changeId): Option
    {
        $runs = DriverRun::query()->withSubject($subject)->newestFirst()->limit(self::READ_LIMIT)->get();
        $change = $runs->flatMap->getNewestFileChanges(self::READ_LIMIT)->firstWhere('id', $changeId);

        return Option::fromValue($change)->map(
            static fn (DriverRunFileChange $found): DriverRunFileChangeResource => $found->asResource(),
        );
    }

    /**
     * The subject of the run the process ran in; none for a process that is gone.
     *
     * @param  string  $processId
     * @return Option<string>
     */
    public function subjectOfProcess(string $processId): Option
    {
        $runId = (string) Process::query()->runIdOf($processId)->value('run_id');
        $run = DriverRun::query()->whereKey($runId)->option();

        return $run->map(static fn (DriverRun $found): string => $found->subject);
    }

    /**
     * The run the process ran in, with its actor and the record it worked for; none for a process that is gone.
     *
     * @param  string  $processId
     * @return Option<RunOrigin>
     */
    public function originOfProcess(string $processId): Option
    {
        $runId = (string) Process::query()->runIdOf($processId)->value('run_id');

        return DriverRun::query()->whereKey($runId)->option()->map(RunOrigin::of(...));
    }

    /**
     * When the run started.
     */
    public function startOf(string $runId): CarbonInterface
    {
        return DriverRun::query()->findOrFail($runId)->created_at;
    }

    /**
     * Whether the actor has a run in the subject that has not ended, also one whose turn was stopped.
     */
    public function hasActiveRunIn(string $actorId, string $subject): bool
    {
        return DriverRun::query()->withOrigin($actorId, $subject)->notEnded()->exists();
    }

    /**
     * The run whose turn works for the subject now; none when no turn runs.
     *
     * @param  string  $subject
     * @return Option<DriverRun>
     */
    public function workingRunOf(string $subject): Option
    {
        return DriverRun::query()->withSubject($subject)->working()->option();
    }

    /**
     * The run the token was made for, while it has not ended; none for an unknown or an empty token.
     *
     * @param  string  $token
     * @return Option<DriverRun>
     */
    public function openRunWithToken(string $token): Option
    {
        return DriverRun::query()->withToken($token)->option();
    }

    /**
     * The run the token was made for, also when it has ended: a command it started in the background reports with it later.
     *
     * @param  string  $token
     * @return Option<DriverRun>
     */
    public function runWithToken(string $token): Option
    {
        return DriverRun::query()->issuedToken($token)->option();
    }

    /**
     * The newest run of the actor that has not ended; none while the actor runs nothing.
     *
     * @param  string  $actorId
     * @return Option<DriverRun>
     */
    public function openRunOfActor(string $actorId): Option
    {
        return DriverRun::query()->openOfActor($actorId)->newestFirst()->option();
    }

    /**
     * How full the context is of the newest running run of these actors that reported it, in whole percent; none while
     * none of them runs or reported it.
     *
     * @param  list<string>  $actorIds
     * @return Option<int>
     */
    public function contextPercentOf(array $actorIds): Option
    {
        $run = DriverRun::query()->forActors($actorIds)->notEnded()->reportingContext()->newestFirst()->option();

        return $run->flatMap(static fn (DriverRun $found): Option => $found->context_percent);
    }

    /**
     * The newest run of the actor, ended or not; none for an actor that never ran.
     *
     * @param  string  $actorId
     * @return Option<DriverRun>
     */
    public function newestRunOf(string $actorId): Option
    {
        return DriverRun::query()->forActors([$actorId])->newestFirst()->option();
    }

    /**
     * The first run in a terminal that began about one of the subjects at or after the time.
     *
     * @param  list<string>  $subjects
     * @param  CarbonInterface  $since
     * @return Option<DriverRun>
     */
    public function firstTerminalRunAbout(array $subjects, CarbonInterface $since): Option
    {
        return DriverRun::query()->withSubjects($subjects)->inTerminalSince($since)->oldest('id')->option();
    }

    /**
     * Where the run that made a shell call works: the run of the saved tool request, or of the background process, of
     * that id; none for an id the journal does not know.
     *
     * @param  string  $callId
     * @return Option<RunOrigin>
     */
    public function originOfCall(string $callId): Option
    {
        $processRunId = (string) Process::query()->runIdOf($callId)->value('run_id');
        $processRun = DriverRun::query()->whereKey($processRunId)->option();

        return DriverRun::query()->withHookCall($callId)->option()->orElse($processRun)->map(RunOrigin::of(...));
    }

    /**
     * Whether the origin names a run of that actor in that subject, stopped, ended or not.
     */
    public function isRunOf(RunOrigin $origin): bool
    {
        return DriverRun::query()->whereKey($origin->runId)->withOrigin($origin->actorId, $origin->subject)->exists();
    }

    /**
     * Whether the origin names a run of that actor in that subject that nobody requested to stop, ended or not.
     */
    public function isUnstoppedRun(RunOrigin $origin): bool
    {
        return DriverRun::query()
            ->whereKey($origin->runId)
            ->withOrigin($origin->actorId, $origin->subject)
            ->notStopRequested()
            ->exists();
    }

    /**
     * Where the actor's newest run in the subject works; none when the actor never ran there.
     *
     * @param  string  $actorId
     * @param  string  $subject
     * @return Option<RunOrigin>
     */
    public function newestOriginOf(string $actorId, string $subject): Option
    {
        return DriverRun::query()->withOrigin($actorId, $subject)->newestFirst()->option()->map(RunOrigin::of(...));
    }

    /**
     * The run a request came from, locked, while it has not ended and nobody requested it to stop; none for any other.
     *
     * @param  RunOrigin  $origin
     * @return Option<DriverRun>
     */
    public function active(RunOrigin $origin): Option
    {
        return DriverRun::query()
            ->whereKey($origin->runId)
            ->withOrigin($origin->actorId, $origin->subject)
            ->active()
            ->lockForUpdate()
            ->option();
    }

    /**
     * The id of the saved request a tool finish answers: the run's one request of that tool with the driver's id, let
     * through, and finished once, read under the run's lock; none for a missing, reused or older id.
     *
     * @param  HookCalled  $call
     * @return Option<string>
     */
    public function requestFor(HookCalled $call): Option
    {
        return $this->database->transaction(fn (): Option => $this->requestIn($call, $this->lockedRunOf($call)));
    }

    /**
     * The run the hook call came from, locked for the rest of the transaction; none when it is gone.
     *
     * @param  HookCalled  $call
     * @return Option<DriverRun>
     */
    private function lockedRunOf(HookCalled $call): Option
    {
        return DriverRun::query()
            ->whereKey($call->runId)
            ->withOrigin($call->actorId, $call->subject)
            ->lockForUpdate()
            ->option();
    }

    /**
     * The files the actor's open run changed, relative to its folder; none while the actor runs nothing.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function changedFilesOfActor(string $actorId): array
    {
        $openRun = DriverRun::query()->openOfActor($actorId)->newestFirst()->option();

        return $openRun->map(static fn (DriverRun $run): array => $run->changedFilePaths())->getOrElse([]);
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
     * The actors in the middle of a turn now: a terminal that is open between turns counts as idle.
     *
     * @return list<string>
     */
    public function workingActorIds(): array
    {
        return DriverRun::query()->inTurn()->pluck('actor_id')->unique()->values()->all();
    }

    /**
     * The subjects among these that a turn works for now.
     *
     * @param  list<string>  $subjects
     * @return list<string>
     */
    public function workingSubjectsOf(array $subjects): array
    {
        return DriverRun::query()->withSubjects($subjects)->working()->pluck('subject')->values()->all();
    }

    /**
     * The id of the request the finish answers, read while its run is locked.
     *
     * @param  Option<DriverRun>  $run
     * @param  HookCalled  $call
     * @return Option<string>
     */
    private function requestIn(HookCalled $call, Option $run = new None()): Option
    {
        $isFinish = $call->isToolFinish();

        foreach ($run as $found) {
            foreach ($call->toolUseId->filter(static fn (): bool => $isFinish) as $driverCallId) {
                foreach ($call->toolName as $toolName) {
                    return $found->requestIdOf($toolName, $driverCallId);
                }
            }
        }

        return None::create();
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
}
