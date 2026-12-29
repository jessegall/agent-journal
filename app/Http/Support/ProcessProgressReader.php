<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Options\Some;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\Dto\ProcessProgress;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Models\Process;
use Illuminate\Support\Collection;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads how far several processes are at once, for the bars of a page.
 */
#[Scoped]
final readonly class ProcessProgressReader
{
    /**
     * How many of the last lines of a command stand on its card at most.
     */
    public const int LINES_LIMIT = 100;

    public function __construct(private ProcessReader $processes) {}

    /**
     * How far each process is or was with its work, by id; those that wait, ended well or do not print it are left out.
     *
     * @param  Collection<int, Process>  $processes
     * @return array<string, ProcessProgress>
     */
    public function progressOf(Collection $processes): array
    {
        return self::progressIn($this->endsOf($processes));
    }

    /**
     * What each process printed last, by id. Those that wait are left out, and so are those that ended well and are not
     * open, as nothing changes there.
     *
     * @param  Collection<int, Process>  $processes
     * @param  list<string>  $openIds  those that show what they printed
     * @return array<string, ProcessObservation>
     */
    public function endsOf(Collection $processes, array $openIds = []): array
    {
        $endedWell = new Some(0);
        $ends = [];

        $followed = $processes->reject(
            static fn (Process $process): bool => $process->status->is(ProcessStatus::Queued)
                || ($process->exit_code->isSameAs($endedWell) && ! in_array($process->id, $openIds, true)),
        );

        $processIds = $followed->map(static fn (Process $process): string => $process->id)->values()->all();

        foreach ($this->processes->endsOf($processIds) as $observation) {
            $ends[$observation->process->id] = $observation;
        }

        return $ends;
    }

    /**
     * How far each of the processes is, for those that print it.
     *
     * @param  array<string, ProcessObservation>  $ends
     * @return array<string, ProcessProgress>
     */
    public static function progressIn(array $ends): array
    {
        $progress = [];

        foreach ($ends as $processId => $observation) {
            foreach ($observation->progress as $found) {
                $progress[$processId] = $found;
            }
        }

        return $progress;
    }

    /**
     * The last lines of the processes whose card is open, for those that printed any.
     *
     * @param  array<string, ProcessObservation>  $ends
     * @param  list<string>  $processIds
     * @return array<string, string>
     */
    public static function linesIn(array $ends, array $processIds): array
    {
        $lines = [];

        foreach (array_intersect_key($ends, array_flip($processIds)) as $processId => $observation) {
            foreach ($observation->withLastLines(self::LINES_LIMIT)->process->output as $printed) {
                $lines[$processId] = $printed;
            }
        }

        return $lines;
    }
}
