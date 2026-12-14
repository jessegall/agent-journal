<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use Domain\Projects\Commands\ChooseProjectTransfer\ChooseProjectTransferCommand;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\CreateProjectLink\CreateProjectLinkCommand;
use Domain\Projects\Commands\CreateProjectStorage\CreateProjectStorageCommand;
use Domain\Projects\Commands\CreateStorageOperation\CreateStorageOperationCommand;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Commands\UpdateProjectLink\UpdateProjectLinkCommand;
use Domain\Projects\Commands\UpdateStorageOperation\UpdateStorageOperationCommand;
use Domain\Projects\Data\ChooseProjectTransferData;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\CreateStorageOperationData;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Data\UpdateProjectLinkData;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Resources\ProjectResource;
use Illuminate\Database\Eloquent\Collection;
use PhpOption\Option;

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
     * The project a linked folder's key belongs to, when that folder starts the journal with the launcher the journal
     * serves: a folder linked before the client was installed on its machine.
     *
     * @param  string  $key
     * @return Option<Project>
     */
    public function findByServedLinkKey(string $key): Option
    {
        $digest = ProjectLink::digestOf($key);

        return Project::query()->linkedByServedKeyDigest($digest)->option();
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
     * The CreateProjectCommand for a caller to yield in its own batch.
     *
     * @param  CreateProjectData  $data
     * @return CreateProjectCommand
     */
    public function createProjectCommand(CreateProjectData $data): CreateProjectCommand
    {
        return new CreateProjectCommand($data);
    }

    /**
     * The CreateProjectStorageCommand for a caller to yield in its own batch.
     *
     * @param  string  $projectId
     * @return CreateProjectStorageCommand
     */
    public function createProjectStorageCommand(string $projectId): CreateProjectStorageCommand
    {
        return new CreateProjectStorageCommand($projectId);
    }

    /**
     * The CreateStorageOperationCommand for a caller to yield in its own batch.
     *
     * @param  string  $projectId
     * @param  CreateStorageOperationData  $data
     * @return CreateStorageOperationCommand
     */
    public function createStorageOperationCommand(
        string $projectId,
        CreateStorageOperationData $data,
    ): CreateStorageOperationCommand {
        return new CreateStorageOperationCommand($projectId, $data);
    }

    /**
     * The UpdateStorageOperationCommand for a caller to yield in its own batch.
     *
     * @param  string  $projectId
     * @param  string  $operationId
     * @param  UpdateStorageOperationData  $data
     * @return UpdateStorageOperationCommand
     */
    public function updateStorageOperationCommand(
        string $projectId,
        string $operationId,
        UpdateStorageOperationData $data,
    ): UpdateStorageOperationCommand {
        return new UpdateStorageOperationCommand($projectId, $operationId, $data);
    }
}
