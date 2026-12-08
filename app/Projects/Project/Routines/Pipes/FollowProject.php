<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines\Pipes;

use App\Bus\Routines\Exceptions\RoutineTimedOut;
use App\Bus\Routines\Routine;
use App\Projects\Project\Routines\Actions\Data\RecordProjectProgress;
use App\Projects\Project\Routines\Data\ProjectProgress;
use App\Projects\Project\Routines\Data\RunningProjectCommand;
use App\Projects\Project\Routines\ProjectCloneRoutine;
use Generator;

final readonly class FollowProject
{
    public function __construct(private ProjectCloneRoutine $routine) {}

    /**
     * @return Generator<int, mixed, mixed, RunningProjectCommand>
     */
    public function handle(RunningProjectCommand $running): Generator
    {
        $progress = yield from $this->awaitProjectProgress($running);

        $record = new RecordProjectProgress($running, $progress);

        return yield $record;
    }

    /**
     * @return Generator<int, mixed, mixed, ProjectProgress>
     */
    private function awaitProjectProgress(RunningProjectCommand $running): Generator
    {
        $wait = Routine::await(fn () => $this->routine->hasChanged($running), 'project-progress', $running);

        try {
            yield Routine::timeoutAt($running->deadline(), $wait);
        } catch (RoutineTimedOut) {
            return new ProjectProgress($running->container->id, false, null);
        }

        return $this->routine->takeProgress($running);
    }
}
