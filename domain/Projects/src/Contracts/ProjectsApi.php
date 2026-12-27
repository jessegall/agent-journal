<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Domains\Contracts\ResourceApi;
use App\Engine\Options\Option;
use Domain\Projects;
use Domain\Projects\Enums\WorkspaceMode;
use Domain\Projects\ProjectFilters;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The projects as other domains reach them.
 *
 * @extends ResourceApi<ProjectContract, ProjectFilters>
 */
#[Scoped]
#[Bind(Projects\ProjectsApi::class)]
interface ProjectsApi extends ResourceApi
{
    /**
     * Chooses a file of a transfer, or leaves it out.
     */
    public function chooseTransferFile(string $projectId, string $transferId, string $path, bool $isChosen): void;

    /**
     * Changes the Git repository the project is kept at.
     */
    public function changeRemote(string $projectId, string $remote): void;

    /**
     * Gives a child agent its folder from the checkout its parent's run mounted: a share to read, or a copy of its own;
     * none for one that only reads while the run works in no project.
     *
     * @param  string  $runId
     * @param  string  $childActorId
     * @param  string  $inboxId
     * @param  WorkspaceMode  $mode
     * @return Option<ProjectCheckoutContract>
     */
    public function startCheckout(
        string $runId,
        string $childActorId,
        string $inboxId,
        WorkspaceMode $mode,
    ): Option;

    /**
     * Creates a project named after the repository at the remote, on the branch, with the work of filling it.
     */
    public function startImport(string $remote, string $branch): ImportOperation;
}
