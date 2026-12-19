<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Commands\ChooseProjectTransfer\ChooseProjectTransferCommand;
use Domain\Projects\Commands\ImportProject\ImportProjectCommand;
use Domain\Projects\Commands\ReserveImportDestination\ReserveImportDestinationCommand;
use Domain\Projects\Commands\StartSubagentCheckout\StartSubagentCheckoutCommand;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Commands\UpdateStorageOperation\UpdateStorageOperationCommand;
use Domain\Projects\Contracts\ImportOperation;
use Domain\Projects\Contracts\ProjectCheckoutContract;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\Projects;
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
use Domain\Projects\Resources\ProjectResource;
use Override;

/**
 * The reads and writes of the projects for other domains.
 */
final readonly class ProjectsApi implements Projects
{
    /**
     * @use AccessesResources<Project, ProjectResource, ProjectFilters>
     */
    use AccessesResources;

    public function __construct(private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findByLinkKey(string $key): Option
    {
        $digest = ProjectLink::digestOf($key);

        return Project::query()
            ->linkedByKeyDigest($digest)
            ->option()
            ->map(static fn (Project $linked): ProjectContract => $linked->holdingProject()->asResource());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function connectionOf(string $projectId): ProjectConnection
    {
        $project = Project::query()->findOrFail($projectId);

        return ProjectConnection::from($project);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function transferStateOf(string $projectId, string $transferId): Option
    {
        $project = Project::query()->findOrFail($projectId);

        if (! $project->hasTransfer($transferId)) {
            return None::create();
        }

        return new Some(TransferState::from($project->getTransfer($transferId)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function chooseTransferFile(string $projectId, string $transferId, string $path, bool $isChosen): void
    {
        $data = ChooseProjectTransferData::new($path, $isChosen);

        $this->commands->dispatch(new ChooseProjectTransferCommand($projectId, $transferId, $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function changeRemote(string $projectId, string $remote): void
    {
        $data = UpdateProjectData::new(remote: $remote);

        $this->commands->dispatch(new UpdateProjectCommand($projectId, $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startSubagentCheckout(
        string $runId,
        string $childActorId,
        string $inboxId,
        DispatchMode $mode,
    ): ProjectCheckoutContract {
        $data = StartSubagentCheckoutData::new($mode);

        return $this->commands->dispatch(new StartSubagentCheckoutCommand($runId, $childActorId, $inboxId, $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function subagentCheckout(string $inboxId): Option
    {
        return ProjectCheckout::query()
            ->forAssignment($inboxId)
            ->option()
            ->map(static fn (ProjectCheckout $checkout): ProjectCheckoutContract => $checkout->asResource());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startImport(string $remote): ImportOperation
    {
        return $this->commands->dispatch(new ImportProjectCommand(CreateProjectData::clonedFrom($remote)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startImportAgain(string $projectId): ImportOperation
    {
        return $this->commands->dispatch(new ReserveImportDestinationCommand($projectId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function importDestinationOf(string $projectId, string $fillId): ImportDestination
    {
        $project = Project::query()->findOrFail($projectId);

        return $project->importDestination($fillId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function completeImport(string $projectId, string $fillId): void
    {
        $data = UpdateStorageOperationData::filled();

        $this->commands->dispatch(new UpdateStorageOperationCommand($projectId, $fillId, $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function failImport(string $projectId, string $fillId, string|Option|null $reason = null): void
    {
        $data = UpdateStorageOperationData::failedWith(Option::ensure($reason));

        $this->commands->dispatch(new UpdateStorageOperationCommand($projectId, $fillId, $data));
    }

    /**
     * Every project.
     *
     * @return ModelQuery<Project>
     */
    private function records(): ModelQuery
    {
        return Project::query();
    }

    /**
     * {@inheritDoc}
     */
    private function unfiltered(): ProjectFilters
    {
        return ProjectFilters::all();
    }
}
