<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines;

use App\Bus\Routines\Contracts\PipelineRoutine;
use App\Bus\Routines\Exceptions\RoutinePayloadInvalid;
use App\Bus\Routines\Flow;
use App\Bus\Routines\PipeSequence;
use App\Bus\Routines\Routine;
use App\Bus\Routines\RoutineType;
use App\Bus\Routines\Update;
use App\Projects\Data\GitObservationReceiptData;
use App\Projects\Data\ProjectCloneReceiptData;
use App\Projects\Project\Routines\Data\ProjectCommandInput;
use App\Projects\Project\Routines\Data\ProjectProgress;
use App\Projects\Project\Routines\Data\RunningProjectCommand;
use App\Projects\Project\Routines\Pipes\FinishProject;
use App\Projects\Project\Routines\Pipes\FollowProject;
use App\Projects\Project\Routines\Pipes\PlanProject;
use App\Projects\Project\Routines\Pipes\StartProject;
use Generator;

final class ProjectCloneRoutine extends Routine implements PipelineRoutine
{
    public const int VERSION = 1;

    private ProjectProgress|null $notice = null;

    public static function type(): RoutineType
    {
        return new RoutineType('project-clone', self::VERSION);
    }

    public static function noticeType(): RoutineType
    {
        return new RoutineType('projectProgress', self::VERSION);
    }

    public static function pipes(): array
    {
        $observe = Flow::repeatWhile([FollowProject::class], self::isFollowing(...));

        return [
            PlanProject::class,
            StartProject::class,
            $observe,
            FinishProject::class,
        ];
    }

    /**
     * @return Generator<int, mixed, mixed, GitObservationReceiptData|ProjectCloneReceiptData>
     */
    public function run(ProjectCommandInput $command): Generator
    {
        return yield from PipeSequence::for($this)->run($command);
    }

    /**
     * @return Generator<int, mixed, mixed, void>
     */
    #[Update]
    public function projectProgress(ProjectProgress $progress): Generator
    {
        $this->notice = $progress;

        yield from [];
    }

    public function hasChanged(RunningProjectCommand $running): bool
    {
        return $this->notice !== null && $running->hasChanged($this->notice);
    }

    public function takeProgress(RunningProjectCommand $running): ProjectProgress
    {
        $notice = $this->notice;
        $this->notice = null;

        if ($this->hasNoProgressChange($notice, $running)) {
            throw RoutinePayloadInvalid::forType(ProjectProgress::class);
        }

        return $notice;
    }

    public static function isFollowing(RunningProjectCommand $running): bool
    {
        return $running->progress->isFollowing;
    }

    /** @phpstan-assert-if-false !=null $notice */
    private function hasNoProgressChange(
        \App\Projects\Project\Routines\Data\ProjectProgress|null $notice,
        \App\Projects\Project\Routines\Data\RunningProjectCommand $running,
    ): bool
    {
        return $notice === null || ! $running->hasChanged($notice);
    }
}
