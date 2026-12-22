<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Docker\Dto\MountSource;
use App\Engine\Domains\Contracts\ResourceApi;
use App\Engine\Options\Option;
use Domain\Projects;
use Domain\Projects\Dto\ImportDestination;
use Domain\Projects\Dto\TransferState;
use Domain\Projects\Enums\DispatchMode;
use Domain\Projects\ProjectFilters;
use Illuminate\Container\Attributes\Bind;

/**
 * The projects as other domains reach them.
 *
 * @extends ResourceApi<ProjectContract, ProjectFilters>
 */
#[Bind(Projects\ProjectsApi::class)]
interface ProjectsApi extends ResourceApi
{
    /**
     * Where a transfer of the project stands; none when the project has no transfer of that id.
     *
     * @param  string  $projectId
     * @param  string  $transferId
     * @return Option<TransferState>
     */
    public function transferStateOf(string $projectId, string $transferId): Option;

    /**
     * Chooses a file of a transfer, or leaves it out.
     */
    public function chooseTransferFile(string $projectId, string $transferId, string $path, bool $isChosen): void;

    /**
     * Whether the checkout is one of the project's own.
     */
    public function isCheckoutOf(string $projectId, string $checkoutId): bool;

    /**
     * Where the agents' Docker finds the files of the project's checkout, to read them only; none when the checkout is
     * not the project's own.
     *
     * @return Option<MountSource>
     */
    public function checkoutSourceOf(string $projectId, string $checkoutId): Option;

    /**
     * The id of the project that holds the folder of this one: itself, or the project it joined as that held the folder
     * already; none for a project that is gone.
     *
     * @param  string  $projectId
     * @return Option<string>
     */
    public function holdingIdOf(string $projectId): Option;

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
     * @param  DispatchMode  $mode
     * @return Option<ProjectCheckoutContract>
     */
    public function startSubagentCheckout(
        string $runId,
        string $childActorId,
        string $inboxId,
        DispatchMode $mode,
    ): Option;

    /**
     * Creates a project named after the repository at the remote, with the work of filling it from there.
     */
    public function startImport(string $remote): ImportOperation;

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
     * @param  string|Option<string>|null  $reason
     */
    public function failImport(string $projectId, string $fillId, string|Option|null $reason = null): void;
}
