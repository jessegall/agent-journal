<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Projects\Commands\CleanProjectLeftover\CleanProjectLeftoverCommand;
use Domain\Projects\Models\ProjectLeftover;
use Domain\Projects\Support\LeftoverCleaner;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Cleans up what is left of a deleted project, one step after another: it waits while an agent still works in one of its
 * volumes, deletes the volumes, and takes away the folders the server gave. A connected folder's files are never touched,
 * its backups stay, and a step that cannot be done yet is done at a later run of the scheduled resume.
 */
final class RemoveProjectLeftover implements BusMessage, ShouldBeUnique, ShouldQueue
{
    public int $tries = 1;

    /**
     * Reading what a volume holds takes longer than the worker of the short jobs allows.
     */
    public string $connection = 'long';

    /**
     * How long, in seconds, the job of a killed worker holds back the next one.
     */
    public int $uniqueFor = 300;

    public function __construct(public readonly string $deletedId) {}

    /**
     * One run for the same deleted project at a time.
     */
    public function uniqueId(): string
    {
        return $this->deletedId;
    }

    /**
     * Does the steps that can be done now, and writes down that all is clean once nothing is left.
     */
    public function handle(CommandBus $commands, LeftoverCleaner $cleaner): void
    {
        $deleted = ProjectLeftover::query()->whereKey($this->deletedId)->uncleaned()->option();

        foreach ($deleted as $leftover) {
            if ($cleaner->cleanUp($leftover)) {
                $commands->dispatch(new CleanProjectLeftoverCommand($this->deletedId));
            }
        }
    }
}
