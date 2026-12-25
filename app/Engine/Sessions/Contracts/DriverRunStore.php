<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use Carbon\CarbonInterface;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The way into the driver runs from outside the engine: the runs that work for one subject, and the tool calls and
 * file changes they hold, the newest first.
 */
#[Scoped]
#[Bind(Sessions\DriverRunStore::class)]
interface DriverRunStore
{
    /**
     * The tools of the types the runs of the subject used, such as the commands they ran, the newest first, each with
     * how it finished.
     *
     * @param  string  $subject
     * @param  list<ToolType>  $types
     * @return list<DriverRunToolCall>
     */
    public function toolCallsOfTypes(string $subject, array $types): array;

    /**
     * The tools the runs of the actor itself used for the subject, the newest first, each with how it finished.
     *
     * @param  string  $actorId
     * @param  string  $subject
     * @return list<DriverRunToolCall>
     */
    public function toolCallsOfActor(string $actorId, string $subject): array;

    /**
     * The one tool the actor itself used for the subject in the request, however long ago; none for a request of
     * another actor or about something else.
     *
     * @param  string  $actorId
     * @param  string  $subject
     * @param  string  $requestId
     * @return Option<DriverRunToolCall>
     */
    public function toolCallOfActor(string $actorId, string $subject, string $requestId): Option;

    /**
     * The sort of tool the agent of each of the runs uses now, by the run: its newest one, while that still runs. A run
     * whose agent uses none is left out.
     *
     * @param  list<string>  $runIds
     * @return array<string, ToolType>
     */
    public function currentToolsOf(array $runIds): array;

    /**
     * The files the runs of the actor itself changed for the subject, the newest first.
     *
     * @param  string  $actorId
     * @param  string  $subject
     * @return list<DriverRunFileChangeResource>
     */
    public function fileChangesOfActor(string $actorId, string $subject): array;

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
     * One tool call of the given types among the newest of the subject's runs; none for one that is not among them.
     *
     * @param  string  $subject
     * @param  list<ToolType>  $types
     * @param  string  $requestId
     * @return Option<DriverRunToolCall>
     */
    public function toolCallOf(string $subject, array $types, string $requestId): Option;

    /**
     * The files the runs of the subject changed, the newest first.
     *
     * @param  string  $subject
     * @return list<DriverRunFileChangeResource>
     */
    public function fileChangesOf(string $subject): array;

    /**
     * The files the run changed, the newest first; none for a run that is gone.
     *
     * @param  string  $runId
     * @return list<DriverRunFileChangeResource>
     */
    public function fileChangesOfRun(string $runId): array;

    /**
     * One file change among the newest of the subject's runs; none for one that is not among them.
     *
     * @param  string  $subject
     * @param  string  $changeId
     * @return Option<DriverRunFileChangeResource>
     */
    public function fileChangeOf(string $subject, string $changeId): Option;

    /**
     * The run the process ran in, with its actor and the record it worked for; none for a process that is gone.
     *
     * @param  string  $processId
     * @return Option<RunOrigin>
     */
    public function originOfProcess(string $processId): Option;

    /**
     * When the run started.
     */
    public function startOf(string $runId): CarbonInterface;

    /**
     * When the newest turn of the run began, in whole seconds as the records of the journal keep their time.
     */
    public function startOfTurn(string $runId): CarbonInterface;

    /**
     * Whether the actor has a run in the subject that has not ended, also one whose turn was stopped.
     */
    public function hasActiveRunIn(string $actorId, string $subject): bool;

    /**
     * The run whose turn works for the subject now; none when no turn runs.
     *
     * @param  string  $subject
     * @return Option<DriverRun>
     */
    public function workingRunOf(string $subject): Option;

    /**
     * The run the token was made for, while it has not ended; none for an unknown or an empty token.
     *
     * @param  string  $token
     * @return Option<DriverRun>
     */
    public function openRunWithToken(string $token): Option;

    /**
     * The run the token was made for, also when it has ended: a command it started in the background reports with it later.
     *
     * @param  string  $token
     * @return Option<DriverRun>
     */
    public function runWithToken(string $token): Option;

    /**
     * The newest run of the actor that has not ended; none while the actor runs nothing.
     *
     * @param  string  $actorId
     * @return Option<DriverRun>
     */
    public function openRunOfActor(string $actorId): Option;

    /**
     * How full the context of these actors is, in whole percent, as their newest run reported it; none when none did, or
     * when it was a terminal that is closed.
     *
     * @param  list<string>  $actorIds
     * @return Option<int>
     */
    public function contextPercentOf(array $actorIds): Option;

    /**
     * At how many tokens the context of the actor is full, as its newest run that said so told; none when none did.
     *
     * @param  string  $actorId
     * @return Option<int>
     */
    public function contextWindowOf(string $actorId): Option;

    /**
     * The newest run of the actor, ended or not, in the subject when given.
     *
     * @param  string  $actorId
     * @param  string|null  $subject
     * @return Option<DriverRun>
     */
    public function newestRunOf(string $actorId, string|null $subject = null): Option;

    /**
     * The newest run of each actor about each of the subjects, ended or not, read for all of them at once: by the actor's
     * id, and then by the subject.
     *
     * @param  list<string>  $actorIds
     * @param  list<string>  $subjects
     * @return array<string, array<string, DriverRun>>
     */
    public function newestRunsOf(array $actorIds, array $subjects): array;

    /**
     * The first run in a terminal that began about one of the subjects at or after the time.
     *
     * @param  list<string>  $subjects
     * @param  CarbonInterface  $since
     * @return Option<DriverRun>
     */
    public function firstTerminalRunForSubjects(array $subjects, CarbonInterface $since): Option;

    /**
     * Where the run that made a shell call works: the run of the saved tool request, or of the background process, of
     * that id; none for an id the journal does not know.
     *
     * @param  string  $callId
     * @return Option<RunOrigin>
     */
    public function originOfCall(string $callId): Option;

    /**
     * Whether the origin names a run of that actor in that subject, stopped, ended or not.
     */
    public function isRunOf(RunOrigin $origin): bool;

    /**
     * Whether the run is one of the actor, in any subject, stopped, ended or not.
     */
    public function isRunOfActor(string $runId, string $actorId): bool;

    /**
     * What the agent wrote at the stop of its turn the journal refused last, when nothing came after it in the turn; none
     * otherwise.
     *
     * @param  RunOrigin  $origin
     * @return Option<string>
     */
    public function wordsOfRefusedStop(RunOrigin $origin): Option;

    /**
     * The prompt that started the newest turn of the run; none when the journal never saw one.
     *
     * @param  RunOrigin  $origin
     * @return Option<DriverRunHookCallResource>
     */
    public function newestPromptOf(RunOrigin $origin): Option;

    /**
     * Whether the origin names a run of that actor in that subject that nobody requested to stop, ended or not.
     */
    public function isUnstoppedRun(RunOrigin $origin): bool;

    /**
     * Where the actor's newest run in the subject works; none when the actor never ran there.
     *
     * @param  string  $actorId
     * @param  string  $subject
     * @return Option<RunOrigin>
     */
    public function newestOriginOf(string $actorId, string $subject): Option;

    /**
     * The run a request came from, locked, while it has not ended and nobody requested it to stop; none for any other.
     *
     * @param  RunOrigin  $origin
     * @return Option<DriverRun>
     */
    public function active(RunOrigin $origin): Option;

    /**
     * The id of the saved request a tool finish answers: the run's one request of that tool with the driver's id, let
     * through, and finished once, read under the run's lock; none for a missing, reused or older id.
     *
     * @param  HookCalled  $call
     * @return Option<string>
     */
    public function requestFor(HookCalled $call): Option;

    /**
     * The files the actor's open run changed, relative to its folder; none while the actor runs nothing.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function changedFilesOfActor(string $actorId): array;

    /**
     * The paths every run of the actor changed, each once, relative to the folder it worked in; those the journal still
     * keeps.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function changedPathsOfActor(string $actorId): array;

    /**
     * The paths changed from the time on, each once, by the actor whose run changed them.
     *
     * @param  CarbonInterface  $since
     * @return array<string, list<string>>
     */
    public function changedPathsSince(CarbonInterface $since): array;

    /**
     * The actors with an open run: a turn, or a terminal that may be idle between turns.
     *
     * @return list<string>
     */
    public function actorIdsWithOpenRun(): array;

    /**
     * The actors in the middle of a turn now: a terminal that is open between turns counts as idle.
     *
     * @return list<string>
     */
    public function workingActorIds(): array;

    /**
     * The actor whose turn works now for each of these subjects that has one, by subject.
     *
     * @param  list<string>  $subjects
     * @return array<string, string>
     */
    public function workingActorsOf(array $subjects): array;

    /**
     * The subjects among these that a turn works for now.
     *
     * @param  list<string>  $subjects
     * @return list<string>
     */
    public function workingSubjectsOf(array $subjects): array;

    /**
     * The subjects among these with a run that did not end, such as a chat whose terminal is connected.
     *
     * @param  list<string>  $subjects
     * @return list<string>
     */
    public function connectedSubjectsOf(array $subjects): array;
}
