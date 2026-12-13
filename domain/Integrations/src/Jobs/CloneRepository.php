<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use Domain\Integrations\Commands\UpdateRepositoryImport\UpdateRepositoryImportCommand;
use Domain\Integrations\Data\UpdateRepositoryImportData;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Support\RepositoryCloner;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\ProjectsApi;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use PhpOption\Option;

/**
 * Clones a waiting import's repository into its project's volume once the volume is ready, and records how it ended.
 */
final class CloneRepository implements BusMessage, ShouldQueue
{
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 30;

    private const int VOLUME_WAIT_SECONDS = 5;

    public function __construct(public readonly string $importId) {}

    /**
     * Clones the import that still waits; one whose volume is not ready yet tries again in a few seconds.
     */
    public function handle(SecretStorage $secrets, RepositoryCloner $cloner, CommandBus $commands, ProjectsApi $projects): void
    {
        foreach (RepositoryImport::findById($this->importId)->filter(self::isWaiting(...)) as $import) {
            $volume = self::volumeOf($import, $projects);

            if ($volume->isEmpty()) {
                $this->release(self::VOLUME_WAIT_SECONDS);

                return;
            }

            $this->clone($import, $volume->get(), $secrets, $cloner, $commands);
        }
    }

    /**
     * Clones the import's repository into the volume and records how it ended.
     */
    private function clone(
        RepositoryImport $import,
        string $volume,
        SecretStorage $secrets,
        RepositoryCloner $cloner,
        CommandBus $commands,
    ): void {
        $account = $import->account;

        try {
            $token = $secrets->open($account->secretReference(), $account->secretOwner());
            $isCloned = $cloner->clone($token, $import->repository, $volume);
        } catch (SecretUnreadable) {
            $isCloned = false;
        }

        $status = $isCloned ? RepositoryImportStatus::Cloned : RepositoryImportStatus::Failed;
        $data = UpdateRepositoryImportData::from(['status' => $status]);

        $commands->dispatch(new UpdateRepositoryImportCommand($import->id, $data));
    }

    /**
     * The name of the project's volume once it is ready; none while it is being made.
     *
     * @return Option<string>
     */
    private static function volumeOf(RepositoryImport $import, ProjectsApi $projects): Option
    {
        return $import->project_id->flatMap($projects->find(...))->flatMap(self::readyVolumeOf(...));
    }

    /**
     * The name of the project's first ready volume.
     *
     * @return Option<string>
     */
    private static function readyVolumeOf(Project $project): Option
    {
        return $project->firstReadySource()->filter(self::isVolume(...))->map(self::locationOf(...));
    }

    /**
     * Whether the storage is a volume.
     */
    private static function isVolume(ProjectStorage $storage): bool
    {
        return $storage->type === StorageType::Volume;
    }

    /**
     * Where the storage is.
     */
    private static function locationOf(ProjectStorage $storage): string
    {
        return $storage->location;
    }

    /**
     * Whether the import still waits to be cloned.
     */
    private static function isWaiting(RepositoryImport $import): bool
    {
        return $import->isWaiting();
    }
}
