<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Integrations\Commands\StartCloneAttempt\StartCloneAttemptCommand;
use Domain\Integrations\Commands\UpdateRepositoryImport\UpdateRepositoryImportCommand;
use Domain\Integrations\Data\StartCloneAttemptData;
use Domain\Integrations\Data\UpdateRepositoryImportData;
use Domain\Integrations\Dtos\CloneAttempt;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Support\RepositoryCloner;
use Domain\Projects\Dtos\CheckoutStart;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\ProjectsApi;
use Domain\Projects\Support\CheckoutGitRunner;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Str;
use PhpOption\None;
use PhpOption\Option;

/**
 * Clones a waiting import's repository into its project's volume once Docker made it, and checks the commit and branch it
 * holds. An attempt is written down before its container starts, so after a crash the job finds that container and reads
 * its result before it tries again.
 */
final class CloneRepository implements BusMessage, ShouldBeUnique, ShouldQueue
{
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 30;

    private const int VOLUME_WAIT_SECONDS = 5;

    private const int EXIT_COMMIT_GONE = 3;

    private const int EXIT_INCOMPLETE = 4;

    private const int TOKEN_LENGTH = 48;

    public function __construct(public readonly string $importId) {}

    /**
     * One run of the same import at a time.
     */
    public function uniqueId(): string
    {
        return $this->importId;
    }

    /**
     * Clones the import that still waits; one whose volume is not made yet tries again in a few seconds.
     */
    public function handle(RepositoryCloner $cloner, CommandBus $commands, ProjectsApi $projects, CheckoutGitRunner $git): void
    {
        foreach (RepositoryImport::findById($this->importId)->filter(self::isWaiting(...)) as $import) {
            $volume = self::volumeOf($import, $projects);

            if ($volume->isEmpty()) {
                $this->release(self::VOLUME_WAIT_SECONDS);

                return;
            }

            $exitCode = $this->runAttempt($import, $volume->get(), $cloner, $commands);
            $data = self::outcomeOf($import, $exitCode, $volume->get(), $git);

            $commands->dispatch(new UpdateRepositoryImportCommand($import->id, $data));
        }
    }

    /**
     * The exit code of the attempt's clone: of the container a crash left behind when Docker still holds it, else of a new
     * attempt.
     */
    private function runAttempt(RepositoryImport $import, string $volume, RepositoryCloner $cloner, CommandBus $commands): int
    {
        foreach (self::leftContainerOf($import, $cloner) as $containerId) {
            return $cloner->resultOf($containerId);
        }

        $token = Str::random(self::TOKEN_LENGTH);
        $data = StartCloneAttemptData::from(['tokenDigest' => hash('sha256', $token)]);

        $commands->dispatch(new StartCloneAttemptCommand($import->id, $data));

        $import->refresh();

        $attempt = CloneAttempt::from([
            'containerName' => $import->containerName(),
            'repository' => $import->repository,
            'branch' => $import->branch,
            'commit' => $import->commit,
            'volume' => $volume,
            'cloneToken' => $token,
        ]);

        return $cloner->resultOf($cloner->start($attempt));
    }

    /**
     * The container a crash left of the import's current attempt; none before its first attempt.
     *
     * @param  RepositoryImport  $import
     * @param  RepositoryCloner  $cloner
     * @return Option<string>
     */
    private static function leftContainerOf(RepositoryImport $import, RepositoryCloner $cloner): Option
    {
        if ($import->attempt === 0) {
            return None::create();
        }

        return $cloner->findAttempt($import->containerName());
    }

    /**
     * How the import ended by the clone's exit code and what the volume holds, with why when it failed.
     */
    private static function outcomeOf(RepositoryImport $import, int $exitCode, string $volume, CheckoutGitRunner $git): UpdateRepositoryImportData
    {
        return match ($exitCode) {
            0 => self::checkedOutcomeOf($import, $git->read($volume)),
            self::EXIT_COMMIT_GONE => UpdateRepositoryImportData::failed(__('integrations.clone.commit_gone')),
            self::EXIT_INCOMPLETE => UpdateRepositoryImportData::failed(__('integrations.clone.incomplete', ['repository' => $import->repository])),
            default => UpdateRepositoryImportData::failed(__('integrations.clone.failed')),
        };
    }

    /**
     * Cloned when the volume holds the commit and branch the preview showed; failed with why when it holds another.
     */
    private static function checkedOutcomeOf(RepositoryImport $import, CheckoutStart $start): UpdateRepositoryImportData
    {
        $isConfirmed = $start->commit === $import->commit && $start->branch === $import->branch;

        if ($isConfirmed) {
            return UpdateRepositoryImportData::cloned();
        }

        return UpdateRepositoryImportData::failed(__('integrations.clone.commit_gone'));
    }

    /**
     * The name of the project's volume once Docker made it; none while it is being made.
     *
     * @param  RepositoryImport  $import
     * @param  ProjectsApi  $projects
     * @return Option<string>
     */
    private static function volumeOf(RepositoryImport $import, ProjectsApi $projects): Option
    {
        return $import->project_id->flatMap($projects->find(...))->flatMap(self::madeVolumeOf(...));
    }

    /**
     * The name of the project's volume that waits for its files.
     *
     * @param  Project  $project
     * @return Option<string>
     */
    private static function madeVolumeOf(Project $project): Option
    {
        $waiting = $project->allVolumeStorages()->first(self::isWaitingForFiles(...));

        return Option::fromValue($waiting)->map(self::locationOf(...));
    }

    /**
     * Whether Docker made the volume and it waits for its files.
     */
    private static function isWaitingForFiles(ProjectStorage $storage): bool
    {
        return $storage->status->is(ProjectStorageStatus::WaitingForFiles);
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
