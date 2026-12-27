<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Engine\Shell\ProcessMemoryReader;
use App\Http\Data\ProcessProgressListData;
use App\Http\Requests\ProcessProgressRequest;
use App\Http\Support\ProcessProgressReader;

/**
 * Gives an open page how far the processes on it are and the memory they hold, as neither raises an event.
 */
final readonly class ShowProcessProgressController
{
    public function __construct(private ProcessProgressReader $progress, private ProcessMemoryReader $memory) {}

    public function __invoke(ProcessProgressRequest $request): ProcessProgressListData
    {
        $processes = $request->processes();

        return ProcessProgressListData::ofProcesses(
            $this->progress->progressOf($processes),
            $this->memory->memoriesOf($processes),
        );
    }
}
