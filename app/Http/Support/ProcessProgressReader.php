<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Options\Some;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Dto\ProcessProgress;
use App\Engine\Shell\Models\Process;
use Illuminate\Support\Collection;

/**
 * Reads how far several processes are at once, for the bars of a page.
 */
final readonly class ProcessProgressReader
{
    public function __construct(private ProcessReader $processes) {}

    /**
     * How far each process is or was with its work, by id; those that ended well or do not print it are left out.
     *
     * @param  Collection<int, Process>  $processes
     * @return array<string, ProcessProgress>
     */
    public function progressOf(Collection $processes): array
    {
        $endedWell = new Some(0);
        $followed = $processes->reject(static fn (Process $process): bool => $process->exit_code->isSameAs($endedWell));
        $progress = [];
        $processIds = $followed->map(static fn (Process $process): string => $process->id)->values()->all();

        foreach ($this->processes->endsOf($processIds) as $observation) {
            foreach ($observation->progress as $found) {
                $progress[$observation->process->id] = $found;
            }
        }

        return $progress;
    }
}
