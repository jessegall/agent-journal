<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Drivers\DriverRegistry;
use App\Engine\Options\Option;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Models\Support\ProcessOutputColumn;
use App\Engine\Shell\Resources\ProcessResource;

/**
 * Reads the shell commands agents ran.
 */
final readonly class ProcessReader
{
    /**
     * The most processes listed at once, and the most lines shown of each.
     */
    private const int PROCESSES_LIMIT = 50;

    /**
     * The lines limit.
     */
    private const int LINES_LIMIT = 200;

    public function __construct(private DriverRegistry $drivers) {}

    /**
     * The process with what it printed so far, cut to its last lines.
     */
    public function read(string $processId, int $linesLimit): ProcessResource
    {
        $process = Process::query()->withOutputEnd()->findOrFail($processId);

        return $this->withOutputEnd($process->asResource())->withLastLines($linesLimit);
    }

    /**
     * The process of the run and its actor with the last lines it printed, as it stands now; none for a process of
     * another run or actor, or one that is gone.
     *
     * @param  string  $processId
     * @param  string  $runId
     * @param  string  $actorId
     * @return Option<ProcessObservation>
     */
    public function observation(string $processId, string $runId, string $actorId): Option
    {
        return Process::query()->withOutputEnd()->forRun($runId, $actorId)->whereKey($processId)->option()
            ->map($this->observationOf(...));
    }

    /**
     * The command line the process runs; none for a process that is gone.
     *
     * @param  string  $processId
     * @return Option<string>
     */
    public function commandOf(string $processId): Option
    {
        return Process::query()->whereKey($processId)->option()
            ->map(static fn (Process $found): string => $found->command);
    }

    /**
     * The processes with the end of what each printed and their times, read at once.
     *
     * @param  list<string>  $processIds
     * @return list<ProcessObservation>
     */
    public function endsOf(array $processIds): array
    {
        $processes = Process::query()->withOutputEnd()->findMany($processIds);
        $ends = [];

        foreach ($processes as $process) {
            $resource = $this->withOutputEnd($process->asResource());

            $ends[] = new ProcessObservation(
                $resource,
                $process->created_at,
                $process->updated_at,
                $process->tool_call_id,
            );
        }

        return $ends;
    }

    /**
     * One process of the subject that runs or ran in the background, with what it printed; none for another.
     *
     * @param  string  $subject
     * @param  string  $processId
     * @return Option<ProcessResource>
     */
    public function backgroundProcessOf(string $subject, string $processId): Option
    {
        $process = Process::query()->inBackgroundOf($subject)->whereKey($processId)->option();

        return $process->map(fn (Process $found): ProcessResource => $this->withOutput($found->asResource()));
    }

    /**
     * Whether a process still runs in one of the folders.
     *
     * @param  list<string>  $folders
     * @return bool
     */
    public function hasRunningIn(array $folders): bool
    {
        return Process::query()->runningInFolders($folders)->exists();
    }

    /**
     * The processes the actor started in the background that still run.
     *
     * @param  string  $actorId
     * @return list<ProcessResource>
     */
    public function runningInBackgroundOf(string $actorId): array
    {
        return Process::query()->forActor($actorId)->runningInBackground()->get()->map->asResource()->values()->all();
    }

    /**
     * The processes agents started in the background while they worked for the subject, each with the last lines it
     * printed, the newest first.
     *
     * @param  string  $subject
     * @return list<ProcessResource>
     */
    public function inBackgroundOf(string $subject): array
    {
        return Process::query()
            ->inBackgroundOf($subject)
            ->withOutputEnd()
            ->newestFirst()
            ->limit(self::PROCESSES_LIMIT)
            ->get()
            ->map(fn (Process $process): ProcessResource => $this->withOutputEnd($process->asResource()))
            ->map(fn (ProcessResource $process): ProcessResource => $process->withLastLines(self::LINES_LIMIT))
            ->values()
            ->all();
    }

    /**
     * The process as it stands now, with the last lines it printed.
     */
    private function observationOf(Process $process): ProcessObservation
    {
        $resource = $this->withOutputEnd($process->asResource())->withLastLines(self::LINES_LIMIT);

        return new ProcessObservation($resource, $process->created_at, $process->updated_at, $process->tool_call_id);
    }

    /**
     * The process with what it printed until now, when it still runs; a process that ended holds its output.
     */
    private function withOutput(ProcessResource $process): ProcessResource
    {
        if ($process->output->isDefined()) {
            return $process;
        }

        $launcher = $this->drivers->processLauncherFor($process->driver);

        return $process->withOutput($launcher->outputOf($process->actorId, $process->id));
    }

    /**
     * The process with the end of what it printed: the end its row was read with once it ended, or the end of what it
     * printed until now while it runs.
     */
    private function withOutputEnd(ProcessResource $process): ProcessResource
    {
        if ($process->output->isDefined()) {
            return $process;
        }

        $launcher = $this->drivers->processLauncherFor($process->driver);
        $printed = $launcher->outputOf($process->actorId, $process->id);
        $end = $printed->map(self::endOf(...));

        return $process->withOutput($end);
    }

    /**
     * The last characters of a process's output that a reader shows.
     */
    private static function endOf(string $printed): string
    {
        return mb_substr($printed, -ProcessOutputColumn::END_CHARACTERS);
    }

    /**
     * The process of one shell tool call of a run.
     *
     * @param  string  $runId
     * @param  string  $toolCallId
     * @return Option<Process>
     */
    public function findByToolCall(string $runId, string $toolCallId): Option
    {
        return Process::query()->withToolCall($runId, $toolCallId)->option();
    }
}
