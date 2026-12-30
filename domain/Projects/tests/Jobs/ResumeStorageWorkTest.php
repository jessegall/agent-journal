<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use Domain\Projects\Commands\CreateProjectStorage\CreateProjectStorageCommand;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Jobs\PrepareProjectVolume;
use Domain\Projects\Jobs\ResumeStorageWork;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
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

        Queue::fake([PrepareProjectVolume::class]);

        $projects = [];

        for ($number = 0; $number <= 50; $number++) {
            $project = $this->projectWithRemote();
            $this->dispatch(new CreateProjectStorageCommand($project->id));
            $projects[] = $project->fresh();
        }

        Queue::fake([PrepareProjectVolume::class]);

        $lastOperationId = $projects[50]->allOperations()->sole()->id;

        $this->resumeWork();

        Queue::assertPushedTimes(PrepareProjectVolume::class, 50);
        Queue::assertNotPushed(
            PrepareProjectVolume::class,
            static fn (PrepareProjectVolume $job): bool => $job->operationId === $lastOperationId,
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
            PrepareProjectVolume::class,
            static fn (PrepareProjectVolume $job): bool => $job->operationId === $lastOperationId,
        );
    }

    /**
     * Queues one round of the storage work that is still running.
     */
    private function resumeWork(): void
    {
        $this->app->make(Dispatcher::class)->dispatchSync(new ResumeStorageWork());
    }
}
