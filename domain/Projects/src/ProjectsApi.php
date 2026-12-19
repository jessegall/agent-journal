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
use Domain\Projects\Commands\ReserveImportDestination\ReserveImportDestinationCommand;
use Domain\Projects\Commands\StartSubagentCheckout\StartSubagentCheckoutCommand;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Commands\UpdateStorageOperation\UpdateStorageOperationCommand;
use Domain\Projects\Data\ChooseProjectTransferData;
use Domain\Projects\Data\CreateProjectData;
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
use Domain\Projects\Resources\ProjectCheckoutResource;
use Domain\Projects\Resources\ProjectResource;
use Domain\Projects\Resources\StorageOperationResource;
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
        $data = ChooseProjectTransferData::new($path, $isChosen);

        $this->commands->dispatch(new ChooseProjectTransferCommand($projectId, $transferId, $data));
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
        $data = UpdateProjectData::new($name, $folder, $remote);

        return $this->commands->dispatch(new UpdateProjectCommand($projectId, $data));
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
        $data = StartSubagentCheckoutData::new($mode);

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
     * @param  string|Option<string>|null  $reason
     * @return ProjectResource
     */
    public function failImportFill(
        string $projectId,
        string $operationId,
        string|Option|null $reason = null,
    ): ProjectResource {
        $data = UpdateStorageOperationData::failedWith(Option::ensure($reason));

        return $this->commands->dispatch(new UpdateStorageOperationCommand($projectId, $operationId, $data));
    }
}
