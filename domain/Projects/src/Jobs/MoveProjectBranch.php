<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Data\MoveProjectBranchData;
use Domain\Projects\Enums\BranchMoveOutcome;
use Domain\Projects\Events\ProjectBranchMoveAnswered;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\BranchMover;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Throwable;

/**
 * Moves a branch where the files of the project are, and answers what came of it.
 */
#[Queue('copies'), Connection('copies')]
final readonly class MoveProjectBranch implements BusMessage, ShouldQueue
{
    public string $connection;

    public int $tries;

    public function __construct(public string $projectId, public string $moveId, public MoveProjectBranchData $move)
    {
        $this->connection = 'long';
        $this->tries = 1;
    }

    /**
     * Raises the answer once the move was tried.
     */
    public function handle(BranchMover $mover, Dispatcher $events): void
    {
        foreach (Project::findById($this->projectId) as $project) {
            $this->answer($events, $project, $mover->move($project, $this->move));
        }
    }

    /**
     * Answers that the move failed when the work stopped halfway.
     */
    public function failed(Throwable $failure): void
    {
        foreach (Project::findById($this->projectId) as $project) {
            $this->answer(app(Dispatcher::class), $project, BranchMoveOutcome::Failed);
        }
    }

    /**
     * Raises the event with the outcome.
     */
    private function answer(Dispatcher $events, Project $project, BranchMoveOutcome $outcome): void
    {
        $events->dispatch(new ProjectBranchMoveAnswered(
            $project->id,
            $project->number,
            $this->moveId,
            $this->move->branch,
            $this->move->fromCommit,
            $this->move->toCommit,
            $outcome,
        ));
    }
}
