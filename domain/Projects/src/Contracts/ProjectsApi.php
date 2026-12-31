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
     * Asks to move a branch of the project from the expected commit to a later one. ProjectBranchMoveAnswered says what
     * came of it, under the id given here.
     */
    public function moveBranch(string $projectId, string $branch, string $fromCommit, string $toCommit): string;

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
