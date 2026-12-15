<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use Domain\Projects\Commands\ChooseProjectTransfer\ChooseProjectTransferCommand;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\CreateProjectLink\CreateProjectLinkCommand;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Commands\ReserveImportDestination\ReserveImportDestinationCommand;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Commands\UpdateProjectLink\UpdateProjectLinkCommand;
use Domain\Projects\Commands\UpdateStorageOperation\UpdateStorageOperationCommand;
use Domain\Projects\Data\ChooseProjectTransferData;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Data\UpdateProjectLinkData;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Dtos\TransferState;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Resources\ProjectResource;
use Domain\Projects\Resources\StorageOperationResource;
use Illuminate\Database\Eloquent\Collection;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The reads and writes of the Projects domain.
 */
final readonly class ProjectsApi implements DomainApi
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------

    /**
     * The project with the id, if there is one.
     *
     * @param  string  $id
     * @return Option<Project>
     */
    public function find(string $id): Option
    {
        return Project::findById($id);
    }

    /**
     * Returns the project with the id, and fails when there is none.
     */
    public function findOrFail(string $id): Project
    {
        return Project::query()->findOrFail($id);
    }

    /**
     * Every project, in the list's order.
     *
     * @return Collection<int, Project>
     */
    public function all(): Collection
    {
        return Project::query()->newestNumberFirst()->listable()->get();
    }

    /**
     * The project a linked folder's key belongs to.
     *
     * @param  string  $key
     * @return Option<Project>
     */
    public function findByLinkKey(string $key): Option
    {
        $digest = ProjectLink::digestOf($key);

        return Project::query()->linkedByKeyDigest($digest)->option();
    }

    /**
     * Where the files of an import's try go: the volume the work of filling fills, once it is made and waits for them;
     * none before.
     *
     * @param  string  $projectId
     * @param  string  $operationId
     * @return Option<string>
     */
    public function importDestinationOf(string $projectId, string $operationId): Option
    {
        $project = Project::query()->findOrFail($projectId);
        $storage = $project->getStorage($project->getOperation($operationId)->storage_id);

        return Option::fromValue($storage)->filter(self::waitsForFiles(...))->map(self::locationOf(...));
    }

    /**
     * Where a transfer of the project stands; none when the project has no transfer of that id.
     *
     * @param  string  $projectId
     * @param  string  $transferId
     * @return Option<TransferState>
     */
    public function transferStateOf(string $projectId, string $transferId): Option
    {
        $project = Project::query()->findOrFail($projectId);

        if (! $project->hasTransfer($transferId)) {
            return None::create();
        }

        return new Some(TransferState::from($project->getTransfer($transferId)));
    }

    // ----------[ Writes ]----------

    /**
     * Chooses a file of a transfer, or leaves it out.
     */
    public function chooseTransferFile(string $projectId, string $transferId, string $path, bool $isChosen): void
    {
        $data = ChooseProjectTransferData::from(['path' => $path, 'isChosen' => $isChosen]);

        $this->commands->dispatch(new ChooseProjectTransferCommand($projectId, $transferId, $data));
    }

    /**
     * Creates a project for the actor and gives back its resource.
     */
    public function create(CreateProjectData $data): ProjectResource
    {
        return $this->commands->dispatch(new CreateProjectCommand($data));
    }

    /**
     * Updates the project and gives back its resource.
     */
    public function update(string $projectId, UpdateProjectData $data): ProjectResource
    {
        return $this->commands->dispatch(new UpdateProjectCommand($projectId, $data));
    }

    /**
     * Gives the project a link that waits on a new one-time code.
     */
    public function createLink(string $projectId): ProjectResource
    {
        return $this->commands->dispatch(new CreateProjectLinkCommand($projectId));
    }

    /**
     * Links the project to the folder its link script reported.
     */
    public function linkFolder(string $projectId, UpdateProjectLinkData $data): ProjectResource
    {
        $command = new UpdateProjectLinkCommand($projectId, $data);

        return $this->commands->dispatch($command);
    }

    /**
     * Deletes the project when no work would be lost that a user must agree to lose.
     */
    public function delete(string $projectId): void
    {
        $this->commands->dispatch(new DeleteProjectCommand($projectId, DeleteProjectData::from([])));
    }

    /**
     * Reserves a new volume of the project for one try of an import, and gives back the work of filling it.
     */
    public function reserveImportDestination(string $projectId): StorageOperationResource
    {
        return $this->commands->dispatch(new ReserveImportDestinationCommand($projectId));
    }

    /**
     * Records how far a step of work on the project's files came, or how it ended.
     */
    public function updateStorageOperation(
        string $projectId,
        string $operationId,
        UpdateStorageOperationData $data,
    ): ProjectResource {
        return $this->commands->dispatch(new UpdateStorageOperationCommand($projectId, $operationId, $data));
    }

    /**
     * Whether the volume is made and waits for its files.
     */
    private static function waitsForFiles(ProjectStorage $storage): bool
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
}
