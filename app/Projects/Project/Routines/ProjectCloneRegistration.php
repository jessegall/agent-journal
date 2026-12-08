<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines;

use App\Bus\Routines\Enums\ScalarType;
use App\Bus\Routines\RoutineRegistry;
use App\Projects\Data\GitObservationReceiptData;
use App\Projects\Data\ProjectCloneReceiptData;
use App\Projects\Data\ProjectFolderReceiptData;
use App\Projects\Data\WorktreeReceiptData;
use App\Projects\Project\Routines\Actions\Data\PlanProjectCommand;
use App\Projects\Project\Routines\Actions\Data\ReadProjectReceipt;
use App\Projects\Project\Routines\Actions\Data\RecordProjectProgress;
use App\Projects\Project\Routines\Actions\Data\StartProjectContainer;
use App\Projects\Project\Routines\Actions\HandlePlanProjectCommand;
use App\Projects\Project\Routines\Actions\HandleReadProjectReceipt;
use App\Projects\Project\Routines\Actions\HandleRecordProjectProgress;
use App\Projects\Project\Routines\Actions\HandleStartProjectContainer;
use App\Projects\Project\Routines\Data\ProjectCommandInput;
use App\Projects\Project\Routines\Data\ProjectCommandPlan;
use App\Projects\Project\Routines\Data\ProjectProgress;
use App\Projects\Project\Routines\Data\RunningProjectCommand;
use App\Projects\Project\Routines\Pipes\FinishProject;
use App\Projects\Project\Routines\Pipes\FollowProject;
use App\Projects\Project\Routines\Pipes\PlanProject;
use App\Projects\Project\Routines\Pipes\StartProject;

final readonly class ProjectCloneRegistration
{
    public const array RECEIPTS = [
        ProjectCloneReceiptData::class,
        GitObservationReceiptData::class,
        ProjectFolderReceiptData::class,
        WorktreeReceiptData::class,
    ];

    private const array ACTIONS = [
        [
            'plan-project-command',
            PlanProjectCommand::class,
            HandlePlanProjectCommand::class,
            ProjectCommandPlan::class,
        ],
        [
            'start-project-container',
            StartProjectContainer::class,
            HandleStartProjectContainer::class,
            RunningProjectCommand::class,
        ],
        [
            'record-project-progress',
            RecordProjectProgress::class,
            HandleRecordProjectProgress::class,
            RunningProjectCommand::class,
        ],
        [
            'read-project-receipt',
            ReadProjectReceipt::class,
            HandleReadProjectReceipt::class,
            self::RECEIPTS,
        ],
    ];

    public function register(RoutineRegistry $registry): void
    {
        $type = ProjectCloneRoutine::type();

        $payloads = [
            ProjectCommandInput::class,
            ProjectCommandPlan::class,
            RunningProjectCommand::class,
            ProjectProgress::class,
            ...self::RECEIPTS,
        ];

        $registry->dataCodecs($type->version, $payloads);
        $registry->dataActions($type->version, self::ACTIONS);
        $this->registerPipes($registry);

        $registry->routine(
            $type->name,
            $type->version,
            ProjectCloneRoutine::class,
            ProjectCommandInput::class,
            self::RECEIPTS,
        );

        $registry->update($type, ProjectCloneRoutine::noticeType(), ProjectProgress::class, ScalarType::Void->value);
    }

    private function registerPipes(RoutineRegistry $registry): void
    {
        $registry->leaf(PlanProject::class, ProjectCommandInput::class, ProjectCommandPlan::class);
        $registry->leaf(StartProject::class, ProjectCommandPlan::class, RunningProjectCommand::class);
        $registry->leaf(FollowProject::class, RunningProjectCommand::class, RunningProjectCommand::class);
        $registry->leaf(FinishProject::class, RunningProjectCommand::class, self::RECEIPTS);
    }
}
