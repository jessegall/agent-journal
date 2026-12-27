<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Drivers\AgentContainer;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\Resources\ProcessResource;
use Illuminate\Support\Facades\File;

/**
 * Runs commands of an agent in a container, with the memory the program beside each saw it hold.
 */
trait MeasuresProcesses
{
    /**
     * Runs the command to its end, with the most memory the program beside it saw it hold.
     */
    private function ran(string $command, int $megabytes, int $exitCode = 0, string $isIncomplete = 'no'): void
    {
        $process = $this->start($command);

        $this->reportMemory($process, $megabytes, $isIncomplete);
        $this->recordEnd($process, $exitCode);
    }

    /**
     * Writes the most memory the program beside the process saw it hold.
     */
    private function reportMemory(ProcessResource $process, int $megabytes, string $isIncomplete = 'no'): void
    {
        $root = config()->string('journal.accounts.driver_stdio_root');
        $folder = new AgentContainer($process->actorId)->processesFolderIn($root);
        $kilobytes = $megabytes * 1024;

        File::ensureDirectoryExists($folder);
        File::put("{$folder}/{$process->id}.memory", "{$kilobytes} {$isIncomplete}\n");
    }

    /**
     * Starts the command, or puts it in the line, with the megabytes its agent expects.
     */
    private function start(string $command, int|null $given = null): ProcessResource
    {
        $data = CreateBackgroundProcessData::new('tests', $command, ProcessType::Test, memoryMegabytes: $given);

        return $this->dispatch(new CreateBackgroundProcessCommand($data));
    }
}
