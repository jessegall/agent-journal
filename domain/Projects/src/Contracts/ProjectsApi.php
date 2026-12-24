<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Docker\Dto\MountSource;
use App\Engine\Domains\Contracts\ResourceApi;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects;
use Domain\Projects\Dto\ImportDestination;
use Domain\Projects\Dto\ProjectName;
use Domain\Projects\Enums\WorkspaceMode;
use Domain\Projects\ProjectFilters;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Support\Collection;

/**
 * The projects as other domains reach them.
 *
 * @extends ResourceApi<ProjectContract, ProjectFilters>
 */
#[Bind(Projects\ProjectsApi::class)]
interface ProjectsApi extends ResourceApi
{
    /**
     * The names of the bounded selection of projects, by project id.
     *
     * @return Collection<string, ProjectName>
     */
    public function findNames(ProjectFilters $filters): Collection;

    /**
     * Chooses a file of a transfer, or leaves it out.
     */
    public function chooseTransferFile(string $projectId, string $transferId, string $path, bool $isChosen): void;

    /**
     * Where the agents' Docker finds the files of the project's checkout, to read them only; none when the checkout is
     * not the project's own.
     *
     * @param  string  $projectId
     * @param  string  $checkoutId
     * @return Option<MountSource>
     */
    public function checkoutSourceOf(string $projectId, string $checkoutId): Option;

    /**
     * Changes the Git repository the project is kept at.
     */
    public function changeRemote(string $projectId, string $remote): void;

    /**
     * Gives a subagent its folder from the checkout its parent's run mounted: a share to read, or a copy of its own;
     * none for one that only reads while the run works in no project.
     *
     * @param  string  $runId
     * @param  string  $childActorId
     * @param  string  $inboxId
     * @param  WorkspaceMode  $mode
     * @return Option<ProjectCheckoutContract>
     */
    public function startSubagentCheckout(
        string $runId,
        string $childActorId,
        string $inboxId,
        WorkspaceMode $mode,
    ): Option;

    /**
     * Creates a project named after the repository at the remote, on the branch, with the work of filling it.
     */
    public function startImport(string $remote, string $branch): ImportOperation;

    /**
     * Starts the work of filling a project from its repository once more, in a volume of its own.
     */
    public function startImportAgain(string $projectId): ImportOperation;

    /**
     * The volume one try of an import fills: being made, waiting for its files at its location, or failed with why.
     */
    public function importDestinationOf(string $projectId, string $fillId): ImportDestination;

    /**
     * Ends the work of filling an import's volume: the files came in whole and are the project's files.
     */
    public function completeImport(string $projectId, string $fillId): void;

    /**
     * Ends the work of filling an import's volume as failed, with why when it is known; the volume is left as it is.
     *
     * @param  string  $projectId
     * @param  string  $fillId
     * @param  Option<string>  $reason
     */
    public function failImport(string $projectId, string $fillId, Option $reason = new None()): void;
}
