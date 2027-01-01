<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ById;
use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Commands\ChooseProjectTransfer\ChooseProjectTransferCommand;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Commands\EndProjectCheckout\EndProjectCheckoutCommand;
use Domain\Projects\Commands\GiveProjectToChat\GiveProjectToChatCommand;
use Domain\Projects\Commands\ImportProject\ImportProjectCommand;
use Domain\Projects\Commands\MoveProjectBranch\MoveProjectBranchCommand;
use Domain\Projects\Commands\NoteLinkMachine\NoteLinkMachineCommand;
use Domain\Projects\Commands\NoteMissingPrograms\NoteMissingProgramsCommand;
use Domain\Projects\Commands\OpenProjectBundle\OpenProjectBundleCommand;
use Domain\Projects\Commands\StartAgentCheckout\StartAgentCheckoutCommand;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Contracts\ImportOperation;
use Domain\Projects\Contracts\ProjectBundleContract;
use Domain\Projects\Contracts\ProjectCheckoutContract;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Data\ChooseProjectTransferData;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\MoveProjectBranchData;
use Domain\Projects\Data\NoteLinkMachineData;
use Domain\Projects\Data\OpenProjectBundleData;
use Domain\Projects\Data\StartAgentCheckoutData;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Enums\BundleSource;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\WorkspaceMode;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBundle;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Resources\ProjectBundleResource;
use Domain\Projects\Resources\ProjectCheckoutResource;
use Domain\Projects\Resources\ProjectResource;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Optional;

/**
 * The reads and writes of the projects for other domains.
 */
#[Scoped]
final readonly class ProjectsApi implements Contracts\ProjectsApi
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
    public function noteMissingPrograms(string $projectId): void
    {
        $this->commands->dispatch(new NoteMissingProgramsCommand($projectId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function noteLinkMachine(
        string $projectId,
        string $folder,
        string $userId,
        string $machineMark,
        Option $machineName = new None(),
    ): void {
        $data = NoteLinkMachineData::new($folder, $userId, $machineMark, $machineName);

        $this->commands->dispatch(new NoteLinkMachineCommand($projectId, $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function moveBranch(string $projectId, string $branch, string $fromCommit, string $toCommit): string
    {
        $data = MoveProjectBranchData::new($branch, $fromCommit, $toCommit);

        return $this->commands->dispatch(new MoveProjectBranchCommand($projectId, $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startCheckout(
        string $runId,
        string $childActorId,
        string $inboxId,
        WorkspaceMode $mode,
        Option $projectId = new None(),
        Option $commit = new None(),
    ): Option {
        $unset = Optional::create();
        $data = StartAgentCheckoutData::new($mode, $projectId->getOrElse($unset), $commit->getOrElse($unset));

        return $this->commands->dispatch(new StartAgentCheckoutCommand($runId, $childActorId, $inboxId, $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startImport(string $remote, string $branch): ImportOperation
    {
        $data = CreateProjectData::clonedFrom($remote, $branch);

        return $this->commands->dispatch(new ImportProjectCommand($data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startRepository(string $name): ProjectContract
    {
        $data = CreateProjectData::newRepository($name);

        return $this->commands->dispatch(new CreateProjectCommand($data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function giveToChat(string $projectId, string $inboxId): void
    {
        $this->commands->dispatch(new GiveProjectToChatCommand($projectId, $inboxId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createCheckout(
        string $projectId,
        FolderMode $mode,
        Option $inboxId = new None(),
    ): ProjectCheckoutContract {
        $data = CreateProjectCheckoutData::fromFolderMode($mode);

        return $this->commands->dispatch(new CreateProjectCheckoutCommand($projectId, $data, $inboxId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function endCheckout(string $projectId, string $checkoutId): ProjectCheckoutContract
    {
        return $this->commands->dispatch(new EndProjectCheckoutCommand($projectId, $checkoutId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findCheckouts(
        ProjectCheckoutFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array {
        return $format->read(
            $filters,
            ProjectCheckout::query(),
            static fn (ProjectCheckout $checkout): ProjectCheckoutResource => $checkout->asResource(),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openBundle(
        string $projectId,
        string $sourceRunId,
        string $readerRunId,
        string $branch,
        BundleSource $source,
        Option $requestedCommit = new None(),
    ): ProjectBundleContract {
        $revision = $requestedCommit->getOrElse(Optional::create());
        $data = OpenProjectBundleData::new($sourceRunId, $readerRunId, $branch, $source, $revision);

        return $this->commands->dispatch(new OpenProjectBundleCommand($projectId, $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findBundles(
        ProjectBundleFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array {
        return $format->read(
            $filters,
            ProjectBundle::queryUnder(Project::query()),
            static fn (ProjectBundle $bundle): ProjectBundleResource => $bundle->asResource(),
        );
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
