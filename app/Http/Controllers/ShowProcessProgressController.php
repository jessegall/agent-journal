<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessMemoryReader;
use App\Http\Data\ProcessProgressListData;
use App\Http\Live\ProcessFollowers;
use App\Http\Requests\ProcessProgressRequest;
use App\Http\Support\ProcessProgressReader;

/**
 * Gives an open page how far the processes on it are, the memory they hold and what the open ones printed, and has
 * those that did not end followed.
 */
final readonly class ShowProcessProgressController
{
    public function __construct(
        private ProcessProgressReader $progress,
        private ProcessMemoryReader $memory,
        private ProcessFollowers $followers,
    ) {}

    public function __invoke(ProcessProgressRequest $request): ProcessProgressListData
    {
        $processes = $request->processes();
        $pending = $processes->filter(static fn (Process $process): bool => $process->status->isPending());
        $pendingIds = $pending->map(static fn (Process $process): string => $process->id)->values()->all();

        $this->followers->follow($request->viewerId(), $pendingIds, $request->openIds());

        $ends = $this->progress->endsOf($processes, $request->openIds());

        return ProcessProgressListData::ofProcesses(
            ProcessProgressReader::progressIn($ends),
            $this->memory->memoriesOf($processes),
            ProcessProgressReader::linesIn($ends, $request->openIds()),
        );
    }
}
