<?php

declare(strict_types=1);

namespace App\Engine\Shell\Contracts;

use App\Engine\Options\Option;
use App\Engine\Shell;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\Dto\ProcessOrigin;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Resources\ProcessResource;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the shell commands agents ran.
 */
#[Scoped]
#[Bind(Shell\ProcessReader::class)]
interface ProcessReader
{
    /**
     * A process already read with the end of its output, as it stands now, cut to its last lines.
     */
    public function observationOf(Process $process, int $linesLimit): ProcessObservation;

    /**
     * How far the process is that a command gave back, with its place in the line and who stopped it.
     */
    public function progressOf(ProcessResource $process): ProcessObservation;

    /**
     * How far a process already read is, as progressOf() says it of one a command gave back.
     */
    public function progressOfRecord(Process $process): ProcessObservation;

    /**
     * The process of the run and its actor with the last lines it printed, as it stands now; none for a process of
     * another run or actor, or one that is gone.
     *
     * @param  string  $processId
     * @param  string  $runId
     * @param  string  $actorId
     * @return Option<ProcessObservation>
     */
    public function observation(string $processId, string $runId, string $actorId): Option;

    /**
     * The command line the process runs; none for a process that is gone.
     *
     * @param  string  $processId
     * @return Option<string>
     */
    public function commandOf(string $processId): Option;

    /**
     * Whose the process is and what it is shown with; none for one no chat shows, or one that is gone.
     *
     * @param  string  $processId
     * @return Option<ProcessOrigin>
     */
    public function originOf(string $processId): Option;

    /**
     * The processes with the end of what each printed and their times, read at once.
     *
     * @param  list<string>  $processIds
     * @return list<ProcessObservation>
     */
    public function endsOf(array $processIds): array;

    /**
     * Whether each existing process reported its start or ended, by process ID.
     *
     * @param  list<string>  $processIds
     * @return array<string, bool>
     */
    public function reportedStartsOf(array $processIds): array;

    /**
     * One process of the subject that runs or ran in the background, with what it printed; none for another.
     *
     * @param  string  $subject
     * @param  string  $processId
     * @return Option<ProcessResource>
     */
    public function backgroundProcessOf(string $subject, string $processId): Option;

    /**
     * One process of a run for the subject with all it printed, as it stands now; none for another, or one that is gone.
     *
     * @param  string  $subject
     * @param  string  $processId
     * @return Option<ProcessObservation>
     */
    public function wholeObservationOf(string $subject, string $processId): Option;

    /**
     * Those of the processes that ended between the two moments, by their ids.
     *
     * @param  list<string>  $processIds
     * @param  CarbonImmutable  $after
     * @param  CarbonImmutable  $before
     * @return list<string>
     */
    public function endedBetween(array $processIds, CarbonImmutable $after, CarbonImmutable $before): array;

    /**
     * The actor's background processes that are running or queued.
     *
     * @param  string  $actorId
     * @return list<ProcessResource>
     */
    public function runningInBackgroundOf(string $actorId): array;

    /**
     * The background processes of these actors that are running or queued.
     *
     * @param  list<string>  $actorIds
     * @return list<ProcessResource>
     */
    public function runningInBackgroundOfAny(array $actorIds): array;

    /**
     * The processes of every agent that are running or queued in the background.
     *
     * @return list<ProcessResource>
     */
    public function pendingOfAgents(): array;

    /**
     * Those of them that began; one that waits in the line, or whose start is still on its way, has nothing to lose.
     *
     * @param  string  $actorId
     * @return list<ProcessResource>
     */
    public function startedInBackgroundOf(string $actorId): array;

    /**
     * The processes agents started in the background while they worked for the subject, each with the last lines it
     * printed, the newest first.
     *
     * @param  string  $subject
     * @return list<ProcessResource>
     */
    public function inBackgroundOf(string $subject): array;

    /**
     * The process of one shell tool call of a run.
     *
     * @param  string  $runId
     * @param  string  $toolCallId
     * @return Option<Process>
     */
    public function findByToolCall(string $runId, string $toolCallId): Option;
}
