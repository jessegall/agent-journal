<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Exceptions\ImageBuildFailed;
use Domain\Projects\Data\FolderWorkData;
use Domain\Projects\Data\MoveProjectBranchData;
use Domain\Projects\Enums\BranchMoveOutcome;
use Domain\Projects\Enums\FolderWorkStatus;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;

/**
 * Moves a branch where the files of a project are: on the user's machine for a linked folder, else in a container.
 */
final readonly class BranchMover
{
    /**
     * The script of the move, which a machine does not have.
     */
    private const string SCRIPT = 'domain/Projects/resources/checkout/lib/move-branch.sh';

    /**
     * How long, in seconds, a machine has to take the move and say what came of it.
     */
    private const int MACHINE_SECONDS_LIMIT = 60;

    public function __construct(
        private CheckoutGitRunner $git,
        private FolderSourceResolver $folders,
        private FolderWorkQueue $queue,
        private Filesystem $files,
    ) {}

    /**
     * What came of moving the branch.
     */
    public function move(Project $project, MoveProjectBranchData $move): BranchMoveOutcome
    {
        $holder = $project->holdingProject();

        try {
            if ($holder->isLinked()) {
                return $this->onMachine($holder, $move);
            }

            return $this->inContainer($holder, $move);
        } catch (ProjectRefused|ConnectionException) {
            return BranchMoveOutcome::Unreachable;
        } catch (ImageBuildFailed|RequestException $failure) {
            report($failure);

            return BranchMoveOutcome::Failed;
        }
    }

    /**
     * Runs Git on the files the project has on the server.
     */
    private function inContainer(Project $project, MoveProjectBranchData $move): BranchMoveOutcome
    {
        $storage = $project->checkoutSource();

        return $this->git->moveBranch($this->folders->gitFolderOf($storage->asResource()), $move);
    }

    /**
     * Sends the script to the machine of the linked folder and waits for what it prints.
     */
    private function onMachine(Project $project, MoveProjectBranchData $move): BranchMoveOutcome
    {
        $digest = $project->findLink()->flatMap(static fn (ProjectLink $link) => $link->agents_key_digest);

        if ($digest->isEmpty() || ! $this->queue->isOnline($digest->get())) {
            return BranchMoveOutcome::Unreachable;
        }

        $key = $digest->get();
        $id = $this->queue->add($key, $project->actor_id, $this->commandOf($move));
        $work = $this->queue->follow($key, $id, self::MACHINE_SECONDS_LIMIT);

        foreach ($work->filter(static fn (FolderWorkData $found): bool => $found->isOver()) as $ended) {
            return $this->outcomeOf($ended);
        }

        $this->queue->stop($key, $id);

        $isNeverRun = $this->queue->find($key, $id)
            ->filter(static fn (FolderWorkData $found): bool => $found->status->is(FolderWorkStatus::NotRun))
            ->isDefined();

        if ($isNeverRun) {
            return BranchMoveOutcome::Unreachable;
        }

        return BranchMoveOutcome::Failed;
    }

    /**
     * What a command the machine is done with says came of the move.
     */
    private function outcomeOf(FolderWorkData $work): BranchMoveOutcome
    {
        if ($work->folderMissing || $work->status->is(FolderWorkStatus::NotRun)) {
            return BranchMoveOutcome::Unreachable;
        }

        return $this->queue->outputOf($work->id)
            ->map(BranchMoveOutcome::fromPrinted(...))
            ->getOrElse(BranchMoveOutcome::Failed);
    }

    /**
     * The line that runs the script on a machine, with the branch and both commits.
     */
    private function commandOf(MoveProjectBranchData $move): string
    {
        $script = $this->files->get(base_path(self::SCRIPT))."\nmove_branch . \"$1\" \"$2\" \"$3\"";
        $words = [$script, 'sh', $move->branch, $move->fromCommit, $move->toCommit];

        return 'sh -c '.implode(' ', array_map(escapeshellarg(...), $words));
    }
}
