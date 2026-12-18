<?php

declare(strict_types=1);

namespace Domain\Projects\Listeners;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\DriverRunStarted;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Models\StorageLock;

/**
 * Locks a project's linked folder for a program that starts in the user's own terminal there, as a turn on the server
 * does, so no agent writes in it at the same time; the lock goes once the program ended its session.
 */
final readonly class LockFolderOfTerminal
{
    public function __construct(private ActorNameReader $actorNames, private CommandBus $commands) {}

    /**
     * Locks the folder of the project linked at the terminal's working folder when nobody else writes near it.
     */
    public function handle(DriverRunStarted $started): void
    {
        if ($started->type->isNot(DriverRunType::Terminal)) {
            return;
        }

        foreach ($started->workingFolder as $location) {
            foreach (Project::query()->withFolderAt($location)->get() as $project) {
                $this->lockFreeFolderOf($project, $started->actorId);
            }
        }
    }

    /**
     * Locks the project's linked folder for the actor when nobody writes in it or near it.
     */
    private function lockFreeFolderOf(Project $project, string $actorId): void
    {
        $folder = self::folderOf($project)->filter(self::isFree(...));

        foreach ($folder as $storage) {
            $data = CreateStorageLockData::from(['holderName' => $this->actorNames->nameOf($actorId)]);

            $this->commands->dispatch(new CreateStorageLockCommand($project->id, $storage->id, $actorId, $data));
        }
    }

    /**
     * The project's linked folder, when it has one.
     *
     * @param  Project  $project
     * @return Option<ProjectStorage>
     */
    private static function folderOf(Project $project): Option
    {
        return $project->findFolderStorage();
    }

    /**
     * Whether no actor writes in the folder or near it.
     */
    private static function isFree(ProjectStorage $storage): bool
    {
        return StorageLock::query()->heldNear($storage->location, $storage->identity)->doesntExist();
    }
}
