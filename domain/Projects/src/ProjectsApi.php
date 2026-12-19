<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Commands\ChooseProjectTransfer\ChooseProjectTransferCommand;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\CreateProjectLink\CreateProjectLinkCommand;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Commands\LinkProjectFolder\LinkProjectFolderCommand;
use Domain\Projects\Commands\ReserveImportDestination\ReserveImportDestinationCommand;
use Domain\Projects\Commands\StartSubagentCheckout\StartSubagentCheckoutCommand;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Commands\UpdateStorageOperation\UpdateStorageOperationCommand;
use Domain\Projects\Data\ChooseProjectTransferData;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Data\LinkProjectFolderData;
use Domain\Projects\Data\StartSubagentCheckoutData;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Dto\ImportDestination;
use Domain\Projects\Dto\ProjectConnection;
use Domain\Projects\Dto\TransferState;
use Domain\Projects\Enums\DispatchMode;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Resources\ProjectCheckoutResource;
use Domain\Projects\Resources\ProjectResource;
use Domain\Projects\Resources\StorageOperationResource;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Optional;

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
     * @return Option<ProjectResource>
     */
    public function find(string $id): Option
    {
        return Project::findById($id)->map(static fn (Project $project): ProjectResource => $project->asResource());
    }

    /**
     * Returns the project with the id, and fails when there is none.
     */
    public function findOrFail(string $id): ProjectResource
    {
        return Project::query()->findOrFail($id)->asResource();
    }

    /**
     * The address of the project's remote repository: its link's when it has one, else its own; none without one.
     *
     * @param  string  $projectId
     * @return Option<string>
     */
    public function remoteAddressOf(string $projectId): Option
    {
        $project = Project::query()->findOrFail($projectId);

        return $project->remoteAddress();
    }

    /**
     * Every storage operation of the project, such as filling a folder from an import.
     *
     * @param  string  $projectId
     * @return Collection<int, StorageOperationResource>
     */
    public function operationsOf(string $projectId): Collection
    {
        $project = Project::query()->findOrFail($projectId);

        return $project->allOperations()->map(
            static fn (StorageOperation $operation): StorageOperationResource => $operation->asResource(),
        );
    }

    /**
     * Every project, in the list's order.
     *
     * @return Collection<int, ProjectResource>
     */
    public function all(): Collection
    {
        return Project::query()
            ->newestNumberFirst()
            ->listable()
            ->get()
            ->map(static fn (Project $project): ProjectResource => $project->asResource());
    }

    /**
     * The project a linked folder's key belongs to.
     *
     * @param  string  $key
     * @return Option<ProjectResource>
     */
    public function findByLinkKey(string $key): Option
    {
        $digest = ProjectLink::digestOf($key);

        $project = Project::query()->linkedByKeyDigest($digest)->option();

        return $project->map(static fn (Project $linked): Project => $linked->holdingProject())->map(
            static fn (Project $project): ProjectResource => $project->asResource(),
        );
    }

    /**
     * The name of the volume that holds the project's files; none for files elsewhere.
     *
     * @param  string  $projectId
     * @return Option<string>
     */
    public function repositoryVolumeOf(string $projectId): Option
    {
        $project = Project::query()->findOrFail($projectId);

        return $project->repositoryVolume();
    }

    /**
     * The volume one try of an import fills: being made, waiting for its files at its location, or failed with why.
     */
    public function importDestinationOf(string $projectId, string $operationId): ImportDestination
    {
        $project = Project::query()->findOrFail($projectId);

        return $project->importDestination($operationId);
    }

    /**
     * The project's connection with the folder it is linked to on a user's machine, and the state of its newest copy.
     */
    public function connectionOf(string $projectId): ProjectConnection
    {
        $project = Project::query()->findOrFail($projectId);

        return ProjectConnection::from($project);
    }

    /**
     * The folder a run in the project works in, read with the project locked until the command ends; none while the
     * project has no folder.
     *
     * @param  string  $projectId
     * @return Option<string>
     */
    public function workingFolderOf(string $projectId): Option
    {
        $project = Project::query()->lockForUpdate()->findOrFail($projectId);

        return $project->folderLocation();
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
        $data = ChooseProjectTransferData::from([
            'path' => $path,
            'isChosen' => $isChosen,
        ]);

        $this->commands->dispatch(new ChooseProjectTransferCommand($projectId, $transferId, $data));
    }

    /**
     * Creates a project for the actor and gives back its resource.
     *
     * @param  string  $name
     * @param  bool  $startsChat
     * @param  bool  $startsRepository
     * @param  string|Optional  $remote
     * @param  Option<string>  $folder
     * @return ProjectResource
     */
    public function create(
        string $name,
        bool $startsChat = false,
        bool $startsRepository = false,
        string|Optional $remote = new Optional(),
        Option $folder = new None(),
    ): ProjectResource {
        $data = CreateProjectData::from(
            [
                'name' => $name,
                'startsChat' => $startsChat,
                'startsRepository' => $startsRepository,
                'remote' => $remote,
                'folder' => $folder,
            ],
        );

        return $this->commands->dispatch(new CreateProjectCommand($data));
    }

    /**
     * Creates a project named after the repository at the remote, to be cloned from it, and gives back its resource.
     */
    public function createCloned(string $remote): ProjectResource
    {
        return $this->commands->dispatch(new CreateProjectCommand(CreateProjectData::clonedFrom($remote)));
    }

    /**
     * Updates the project and gives back its resource.
     */
    public function update(
        string $projectId,
        string|Optional $name = new Optional(),
        string|Optional $folder = new Optional(),
        string|Optional $remote = new Optional(),
    ): ProjectResource {
        $data = UpdateProjectData::from([
            'name' => $name,
            'folder' => $folder,
            'remote' => $remote,
        ]);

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
     *
     * @param  string  $projectId
     * @param  string  $code
     * @param  string  $machine
     * @param  string  $folder
     * @param  Option<string>  $remote
     * @return ProjectResource
     */
    public function linkFolder(
        string $projectId,
        string $code,
        string $machine,
        string $folder,
        Option $remote = new None(),
    ): ProjectResource {
        $data = LinkProjectFolderData::from(
            [
                'code' => $code,
                'machine' => $machine,
                'folder' => $folder,
                'remote' => $remote,
            ],
        );

        $command = new LinkProjectFolderCommand($projectId, $data);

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
     * Gives a subagent its folder from the checkout its parent's run mounted: a share to read, or a copy of its own.
     */
    public function startSubagentCheckout(
        string $runId,
        string $childActorId,
        string $inboxId,
        DispatchMode $mode,
    ): ProjectCheckoutResource {
        $data = StartSubagentCheckoutData::from(['mode' => $mode]);

        return $this->commands->dispatch(new StartSubagentCheckoutCommand($runId, $childActorId, $inboxId, $data));
    }

    /**
     * The checkout of the subagent the assignment in the inbox started; none once it is gone.
     *
     * @param  string  $inboxId
     * @return Option<ProjectCheckoutResource>
     */
    public function subagentCheckout(string $inboxId): Option
    {
        return ProjectCheckout::query()
            ->forAssignment($inboxId)
            ->option()
            ->map(static fn (ProjectCheckout $checkout): ProjectCheckoutResource => $checkout->asResource());
    }

    /**
     * Reserves a new volume of the project for one try of an import, and gives back the work of filling it.
     */
    public function reserveImportDestination(string $projectId): StorageOperationResource
    {
        return $this->commands->dispatch(new ReserveImportDestinationCommand($projectId));
    }

    /**
     * Ends the work of filling an import's volume: the files came in whole and are the project's files.
     */
    public function completeImportFill(string $projectId, string $operationId): ProjectResource
    {
        $data = UpdateStorageOperationData::filled();

        return $this->commands->dispatch(new UpdateStorageOperationCommand($projectId, $operationId, $data));
    }

    /**
     * Ends the work of filling an import's volume as failed, with why when it is known; the volume is left as it is.
     *
     * @param  string  $projectId
     * @param  string  $operationId
     * @param  Option<string>  $reason
     * @return ProjectResource
     */
    public function failImportFill(string $projectId, string $operationId, Option $reason = new None()): ProjectResource
    {
        $data = UpdateStorageOperationData::failedWith($reason);

        return $this->commands->dispatch(new UpdateStorageOperationCommand($projectId, $operationId, $data));
    }
}
