<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Commands\StartCloneAttempt\StartCloneAttemptCommand;
use Domain\Integrations\Commands\UpdateRepositoryImport\UpdateRepositoryImportCommand;
use Domain\Integrations\Data\StartCloneAttemptData;
use Domain\Integrations\Data\UpdateRepositoryImportData;
use Domain\Integrations\Dto\CloneAttempt;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Support\RepositoryCloner;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Dto\ImportDestination;
use Domain\Projects\ProjectFilters;
use Illuminate\Bus\Queueable;
use Illuminate\Container\Container;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Str;

/**
 * Clones a waiting import's repository into its project's volume once Projects made it, at the commit and branch the
 * preview showed, on the worker for long jobs. An attempt is written down before its container starts, so after a crash
 * the job finds that container and reads its result before it tries again.
 */
#[Queue('long'), Connection('long')]
final class CloneRepository implements BusMessage, ShouldBeUnique, ShouldQueue
{
    use InteractsWithQueue;
    use Queueable;

    private const int VOLUME_WAIT_SECONDS = 5;

    private const int EXIT_COMMIT_GONE = 3;

    private const int EXIT_INCOMPLETE = 4;

    private const int TOKEN_LENGTH = 48;

    public int $tries = 30;

    /**
     * How long, in seconds, the job of a killed worker holds back the next one.
     */
    public int $uniqueFor = 300;

    public function __construct(public readonly string $importId) {}

    /**
     * One run of the same import at a time.
     */
    public function uniqueId(): string
    {
        return $this->importId;
    }

    /**
     * Clones the import that still waits once its volume waits for the files; while the volume is made it tries again
     * in a few seconds, and a volume that could not be made fails the import with why.
     */
    public function handle(RepositoryCloner $cloner, CommandBus $commands, ProjectsApi $projects): void
    {
        foreach (RepositoryImport::findById($this->importId)->filter(self::isWaiting(...)) as $import) {
            foreach ($import->fill_operation_id as $fillId) {
                $selected = ProjectFilters::all()->only($import->project_id->get())->withImport($fillId);
                $project = $projects->findFirst($selected)->get();

                $this->goOnWith($import, $project->importDestination(), $cloner, $commands);
            }
        }
    }

    /**
     * Fails the import that still waits once the queue gave up on its job, so it never waits for good.
     */
    public function failed(): void
    {
        $commands = Container::getInstance()->make(CommandBus::class);
        $data = UpdateRepositoryImportData::failed(__('integrations.clone.failed'));

        foreach (RepositoryImport::findById($this->importId)->filter(self::isWaiting(...)) as $import) {
            self::fail($import, $data, $commands);
        }
    }

    /**
     * Waits while the volume is made, clones once it waits for its files, and fails the import when it was not made.
     */
    private function goOnWith(
        RepositoryImport $import,
        ImportDestination $destination,
        RepositoryCloner $cloner,
        CommandBus $commands,
    ): void {
        if ($destination->isPreparing()) {
            $this->release(self::VOLUME_WAIT_SECONDS);

            return;
        }

        if ($destination->hasFailed()) {
            $data = UpdateRepositoryImportData::fromImportDestination($destination);

            self::fail($import, $data, $commands);

            return;
        }

        $this->cloneInto($import, $destination, $cloner, $commands);
    }

    /**
     * Clones the repository into the volume and marks the import cloned or failed by how the clone ended.
     */
    private function cloneInto(
        RepositoryImport $import,
        ImportDestination $destination,
        RepositoryCloner $cloner,
        CommandBus $commands,
    ): void {
        $exitCode = $this->runAttempt($import, $destination->location, $cloner, $commands);
        $data = self::outcomeOf($import, $exitCode);

        $commands->dispatch(new UpdateRepositoryImportCommand($import->id, $data));
    }

    /**
     * Marks the import failed, with why when the end says it.
     */
    private static function fail(RepositoryImport $import, UpdateRepositoryImportData $data, CommandBus $commands): void
    {
        $commands->dispatch(new UpdateRepositoryImportCommand($import->id, $data));
    }

    /**
     * The exit code of the attempt's clone: of the container a crash left behind when Docker still holds it, else of a
     * new attempt.
     */
    private function runAttempt(
        RepositoryImport $import,
        string $volume,
        RepositoryCloner $cloner,
        CommandBus $commands,
    ): int {
        foreach (self::leftContainerOf($import, $cloner) as $containerId) {
            return $cloner->resultOf($containerId);
        }

        $cloneToken = Str::random(self::TOKEN_LENGTH);
        $data = StartCloneAttemptData::new(hash('sha256', $cloneToken));

        $commands->dispatch(new StartCloneAttemptCommand($import->id, $data));

        $import->refresh();

        $attempt = new CloneAttempt(
            containerName: $import->containerName(),
            repository: $import->repository,
            branch: $import->branch,
            commit: $import->commit,
            volume: $volume,
            cloneToken: $cloneToken,
        );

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
     * How the import ended by the clone's exit code, with why when it failed; the clone checks the commit and branch it
     * left in the volume itself.
     */
    private static function outcomeOf(RepositoryImport $import, int $exitCode): UpdateRepositoryImportData
    {
        return match ($exitCode) {
            0 => UpdateRepositoryImportData::cloned(),
            self::EXIT_COMMIT_GONE => UpdateRepositoryImportData::failed(__('integrations.clone.commit_gone')),
            self::EXIT_INCOMPLETE => self::incompleteOutcomeOf($import),
            default => UpdateRepositoryImportData::failed(__('integrations.clone.failed')),
        };
    }

    /**
     * The end of an import whose repository needs files from elsewhere.
     */
    private static function incompleteOutcomeOf(RepositoryImport $import): UpdateRepositoryImportData
    {
        $reason = __('integrations.clone.incomplete', ['repository' => $import->repository]);

        return UpdateRepositoryImportData::failed($reason);
    }

    /**
     * Whether the import still waits to be cloned.
     */
    private static function isWaiting(RepositoryImport $import): bool
    {
        return $import->isWaiting();
    }
}
