<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines\Actions;

use App\Bus\Routines\ActionResult;
use App\Projects\Contracts\ProjectCloneAccess;
use App\Projects\Data\CloneProgressData;
use App\Projects\Project\Routines\Actions\Data\RecordProjectProgress;
use App\Projects\Project\Routines\Data\ProjectProgress;
use App\Projects\Project\Routines\Data\RunningProjectCommand;

final readonly class HandleRecordProjectProgress
{
    public function __construct(private ProjectCloneAccess $clones) {}

    public function run(RecordProjectProgress $action): ActionResult
    {
        $running = $action->running;
        $progress = $action->progress;
        $this->publish($running, $progress);

        return ActionResult::returned($running->withProgress($progress));
    }

    private function publish(RunningProjectCommand $running, ProjectProgress $observed): void
    {
        $command = $running->command;
        $generation = $command->credentialGeneration;
        $progress = $observed->progress;

        if ($this->hasProgressToRecord($generation, $progress)) {
            $this->clones->publish($command->operationId, $generation, $progress);
        }
    }

    /**
     * @phpstan-assert-if-true !=null $generation
     * @phpstan-assert-if-true !=null $progress
     */
    private function hasProgressToRecord(
        string|null $generation = null,
        CloneProgressData|null $progress = null,
    ): bool {
        return $generation !== null && $progress !== null;
    }
}
