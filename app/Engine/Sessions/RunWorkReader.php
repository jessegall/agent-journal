<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use Illuminate\Container\Attributes\Scoped;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Sessions\Contracts\RunWorkSource;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Models\Process;

/**
 * Reads whether a run is done: nothing it started waits or runs, and nothing is on its way to its agent.
 */
#[Scoped]
final readonly class RunWorkReader
{
    public function __construct(private Journal $journal) {}

    /**
     * Whether something of the run is left: a process it or a native child of it started, or what an enabled domain
     * says is still to come.
     */
    public function hasWorkLeft(DriverRun $run): bool
    {
        $pending = Process::query()->pendingInBackground()->startedByTool()->inHostRun($run->id);

        if ($pending->exists()) {
            return true;
        }

        return array_any(
            $this->journal->extensions()->implementing(RunWorkSource::class)->make(),
            static fn (RunWorkSource $source): bool => $source->hasWorkFor($run),
        );
    }
}
