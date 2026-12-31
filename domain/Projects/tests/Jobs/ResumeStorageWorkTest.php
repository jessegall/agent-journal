<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\CreateProjectStorage\CreateProjectStorageCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Jobs\InspectStorage;
use Domain\Projects\Jobs\PrepareProjectRepository;
use Domain\Projects\Jobs\ResumeStorageWork;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ResumeStorageWork::class)]
final class ResumeStorageWorkTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_a_project_outside_the_first_round_is_queued_after_earlier_work_was_tried_again(): void
    {
        $this->actor();

        $this->agentsDocker()->output = "Filesystem 1024-blocks Used Available Capacity Mounted on\n"
            ."/dev/vda1 2097152000 165675008 1931476992 8% /files\n";

        Queue::fake([PrepareProjectRepository::class]);

        $projects = [];

        for ($number = 0; $number <= 50; $number++) {
            $project = $this->projectIn('');

            $this->dispatch(new CreateProjectStorageCommand($project->id));

            $projects[] = $project->fresh();
        }

        Queue::fake([PrepareProjectRepository::class]);

        $lastOperationId = $projects[50]->allOperations()->sole()->id;

        $this->resumeWork();

        Queue::assertPushedTimes(PrepareProjectRepository::class, 50);

        Queue::assertNotPushed(
            PrepareProjectRepository::class,
            static fn (PrepareProjectRepository $job): bool => $job->operationId === $lastOperationId,
        );

        $this->travel(1)->minute();

        foreach (array_slice($projects, 0, 50) as $project) {
            $operation = $project->allOperations()->sole();

            $this->recordWork(
                $project->id,
                $operation->id,
                StorageOperationStatus::Running,
                StorageStepResultData::nothing(),
                0,
            );
        }

        $this->resumeWork();

        Queue::assertPushed(
            PrepareProjectRepository::class,
            static fn (PrepareProjectRepository $job): bool => $job->operationId === $lastOperationId,
        );
    }

    #[WritesRecords('a failed repository whose storage an older version left waiting for a check')]
    public function test_a_volume_left_waiting_for_a_check_after_its_repository_failed_is_checked_again(): void
    {
        $this->actor();

        $this->agentsDocker();

        Queue::fake([PrepareProjectRepository::class]);

        $created = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Garden planner', true)));
        $project = Project::query()->findOrFail($created->id);
        $operation = $project->allOperations()->sole();

        $this->recordWork(
            $project->id,
            $operation->id,
            StorageOperationStatus::Failed,
            StorageStepResultData::nothing(),
            0,
        );

        $storage = $project->fresh()->allVolumeStorages()->sole();

        $storage->forceFill(['status' => ProjectStorageStatus::NotChecked])->save();

        Queue::fake([InspectStorage::class]);

        $this->resumeWork();

        Queue::assertPushed(
            InspectStorage::class,
            static fn (InspectStorage $job): bool => $job->projectId === $project->id,
        );

        $this->app->make(Dispatcher::class)->dispatchSync(new InspectStorage($project->id));

        $this->assertSame(ProjectStorageStatus::Failed, $storage->fresh()->status);
    }

    /**
     * Queues one round of the storage work that is still running.
     */
    private function resumeWork(): void
    {
        $this->app->make(Dispatcher::class)->dispatchSync(new ResumeStorageWork());
    }
}
