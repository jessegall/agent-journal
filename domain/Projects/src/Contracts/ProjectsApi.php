<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Domains\ById;
use App\Engine\Domains\Contracts\ResourceApi;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\Paginated;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects;
use Domain\Projects\Enums\BundleSource;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\WorkspaceMode;
use Domain\Projects\ProjectBundleFilters;
use Domain\Projects\ProjectCheckoutFilters;
use Domain\Projects\ProjectFilters;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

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
     * Notes that the machine of the project's linked folder has no program to run.
     */
    public function noteMissingPrograms(string $projectId): void;

    /**
     * Notes the machine a program connected from in the folder of the user's link: a link without a mark gets it when no
     * other machine of the user holds that folder, and a link of the mark takes the machine's newest name.
     *
     * @param  string  $projectId
     * @param  string  $folder
     * @param  string  $userId
     * @param  string  $machineMark
     * @param  Option<string>  $machineName
     */
    public function noteLinkMachine(
        string $projectId,
        string $folder,
        string $userId,
        string $machineMark,
        Option $machineName = new None(),
    ): void;

    /**
     * Asks to move a branch of the project from the expected commit to a later one. ProjectBranchMoveAnswered says what
     * came of it, under the id given here.
     */
    public function moveBranch(string $projectId, string $branch, string $fromCommit, string $toCommit): string;

    /**
     * Creates a project of the name with a new Git repository that the journal keeps.
     */
    public function startRepository(string $name): ProjectContract;

    /**
     * Gives the project to the chat for the user who acts, without a folder, which only createCheckout gives; when an
     * agent acts nothing changes.
     */
    public function giveToChat(string $projectId, string $inboxId): void;

    /**
     * Gives whoever acts a folder in the project to work in from its next turn on, in place of the one it had; the card
     * of the folder goes to the chat given, or else to the chat it works in now.
     *
     * @param  string  $projectId
     * @param  FolderMode  $mode
     * @param  Option<string>  $inboxId
     * @return ProjectCheckoutContract
     */
    public function createCheckout(
        string $projectId,
        FolderMode $mode,
        Option $inboxId = new None(),
    ): ProjectCheckoutContract;

    /**
     * Gives a child agent its folder from the checkout its parent's run mounted: a share to read, or a copy of its own;
     * none for one that only reads while the run works in no project. A named project or commit is copied or read in
     * place of that checkout; refused for a project of another user, or one without files on the server.
     *
     * @param  string  $runId
     * @param  string  $childActorId
     * @param  string  $inboxId
     * @param  WorkspaceMode  $mode
     * @param  Option<string>  $projectId  none for the project of the run
     * @param  Option<string>  $commit  none for the commit the parent stands on
     * @return Option<ProjectCheckoutContract>
     */
    public function startCheckout(
        string $runId,
        string $childActorId,
        string $inboxId,
        WorkspaceMode $mode,
        Option $projectId = new None(),
        Option $commit = new None(),
    ): Option;

    /**
     * Ends the checkout and returns its ended record. Cleanup keeps worktrees with unmerged commits or new files.
     */
    public function endCheckout(string $projectId, string $checkoutId): ProjectCheckoutContract;

    /**
     * Finds checkouts for a bounded selection, in the requested format.
     *
     * @template TResult of Collection<string, mixed>|LengthAwarePaginator<int, mixed>|array<array-key, string>
     *
     * @param  ProjectCheckoutFilters  $filters
     * @param  ResultFormat<TResult>  $format
     * @return ($format is ById ? Collection<string, covariant ProjectCheckoutContract>
     *     : ($format is Paginated ? LengthAwarePaginator<int, covariant ProjectCheckoutContract> : TResult))
     */
    public function findCheckouts(
        ProjectCheckoutFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array;

    /**
     * Creates a project named after the repository at the remote, on the branch, with the work of filling it.
     */
    public function startImport(string $remote, string $branch): ImportOperation;

    /**
     * Reserves a bundle for an owner, including the runs allowed to pack and read it.
     *
     * @param  string  $projectId
     * @param  string  $sourceRunId
     * @param  string  $readerRunId
     * @param  string  $branch
     * @param  BundleSource  $source
     * @param  Option<string>  $requestedCommit
     * @return ProjectBundleContract
     */
    public function openBundle(
        string $projectId,
        string $sourceRunId,
        string $readerRunId,
        string $branch,
        BundleSource $source,
        Option $requestedCommit = new None(),
    ): ProjectBundleContract;

    /**
     * Finds branch bundles for a bounded selection, in the requested format.
     *
     * @template TResult of Collection<string, mixed>|LengthAwarePaginator<int, mixed>|array<array-key, string>
     *
     * @param  ProjectBundleFilters  $filters
     * @param  ResultFormat<TResult>  $format
     * @return ($format is ById ? Collection<string, covariant ProjectBundleContract> : ($format is Paginated ? LengthAwarePaginator<int, covariant ProjectBundleContract> : TResult))
     */
    public function findBundles(
        ProjectBundleFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array;
}
