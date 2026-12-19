<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Domains\Contracts\ResourceApi;
use App\Engine\Options\Option;
use Domain\Projects\Dto\ImportDestination;
use Domain\Projects\Dto\ProjectConnection;
use Domain\Projects\Dto\TransferState;
use Domain\Projects\Enums\DispatchMode;
use Domain\Projects\ProjectFilters;
use Domain\Projects\ProjectsApi;
use Illuminate\Container\Attributes\Bind;

/**
 * The projects as other domains reach them.
 *
 * @extends ResourceApi<ProjectContract, ProjectFilters>
 */
#[Bind(ProjectsApi::class)]
interface Projects extends ResourceApi
{
    /**
     * The project a linked folder's key belongs to.
     *
     * @param  string  $key
     * @return Option<ProjectContract>
     */
    public function findByLinkKey(string $key): Option;

    /**
     * The project's connection with the folder it is linked to on a user's machine, and the state of its newest copy.
     */
    public function connectionOf(string $projectId): ProjectConnection;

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
     * Changes the Git repository the project is kept at.
     */
    public function changeRemote(string $projectId, string $remote): void;

    /**
     * Gives a subagent its folder from the checkout its parent's run mounted: a share to read, or a copy of its own.
     */
    public function startSubagentCheckout(
        string $runId,
        string $childActorId,
        string $inboxId,
        DispatchMode $mode,
    ): ProjectCheckoutContract;

    /**
     * The checkout of the subagent the assignment in the inbox started; none once it is gone.
     *
     * @param  string  $inboxId
     * @return Option<ProjectCheckoutContract>
     */
    public function subagentCheckout(string $inboxId): Option;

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
