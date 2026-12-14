<?php

declare(strict_types=1);

namespace Domain\Projects\Listeners;

use App\Engine\Actors\ActorNameReader;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\DriverRunStarted;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Models\StorageLock;
use Illuminate\Support\Str;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Locks a project's linked folder for a program that starts in the user's own terminal there, as a turn on the server
 * does, so no agent writes in it at the same time; the lock goes once the program ended its session.
 */
final readonly class LockFolderOfTerminal
{
    private const string PROJECT_SUBJECT_PREFIX = 'project:';

    public function __construct(private ActorNameReader $actorNames, private CommandBus $commands) {}

    /**
     * Locks the folder of the terminal's project when nobody else writes near it.
     */
    public function handle(DriverRunStarted $started): void
    {
        foreach (self::projectIdOf($started) as $projectId) {
            $this->lockFreeFolderOf($projectId, $started->actorId);
        }
    }

    /**
     * The project a program in the user's own terminal works in; none for any other run.
     *
     * @param  DriverRunStarted  $started
     * @return Option<string>
     */
    private static function projectIdOf(DriverRunStarted $started): Option
    {
        $isOfProject = str_starts_with($started->subject, self::PROJECT_SUBJECT_PREFIX);
        $isProjectTerminal = $started->type->is(DriverRunType::Terminal) && $isOfProject;

        if (! $isProjectTerminal) {
            return None::create();
        }

        return new Some(Str::after($started->subject, self::PROJECT_SUBJECT_PREFIX));
    }

    /**
     * Locks the project's linked folder for the actor when nobody writes in it or near it.
     */
    private function lockFreeFolderOf(string $projectId, string $actorId): void
    {
        $folder = Project::findById($projectId)->flatMap(self::folderOf(...))->filter(self::isFree(...));

        foreach ($folder as $storage) {
            $data = CreateStorageLockData::from(['holderName' => $this->actorNames->nameOf($actorId)]);

            $this->commands->dispatch(new CreateStorageLockCommand($projectId, $storage->id, $actorId, $data));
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
