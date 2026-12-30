<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Docker\Dto\VolumeInspection;
use Domain\Projects\Commands\CreateProjectStorage\CreateProjectStorageCommand;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Jobs\PrepareProjectVolume;
use Domain\Projects\Jobs\ResumeStorageWork;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(PrepareProjectVolume::class)]
final class PrepareProjectVolumeTest extends EngineTestCase
{
    use SeedsStorage;

    private SeenDocker $docker;

    public function test_the_volume_is_made_checked_and_kept_with_its_facts(): void
    {
        $project = $this->preparing();

        $this->runJob($project);

        $storage = $project->allVolumeStorages()->sole();

        $this->assertSame(ProjectStorageStatus::Ready, $storage->status);
        $this->assertSame($storage->location, $storage->volume->get()->name);
        $this->assertSame(StorageOperationStatus::Done, $project->allOperations()->sole()->status);
        $this->assertSame(1, $this->volumesNamed($storage->location));
    }

    public function test_a_job_that_stopped_after_its_first_step_goes_on_and_makes_no_second_volume(): void
    {
        $project = $this->preparing();
        $storage = $project->allVolumeStorages()->sole();

        $this->docker->ensureVolume($storage->reservation($this->installation()));

        $this->stopAtStep($project->allOperations()->sole(), 1);

        $this->runJob($project);

        $this->assertSame(1, $this->volumesNamed($storage->location));
        $this->assertSame(StorageOperationStatus::Done, $project->allOperations()->sole()->status);
    }

    public function test_work_whose_steps_are_done_but_whose_end_was_never_saved_still_gives_its_volume(): void
    {
        $project = $this->preparing();
        $storage = $project->allVolumeStorages()->sole();

        $this->docker->ensureVolume($storage->reservation($this->installation()));

        $this->stopAtStep($project->allOperations()->sole(), 2);

        $this->runJob($project);

        $this->assertTrue($storage->fresh()->volume->isDefined());
        $this->assertSame(ProjectStorageStatus::Ready, $storage->fresh()->status);
    }

    public function test_work_that_ended_or_whose_project_is_gone_is_left_alone(): void
    {
        $project = $this->preparing();
        $operation = $project->allOperations()->sole();

        $this->runJob($project);

        $volumes = count($this->docker->volumes);

        $this->runJob($project);

        $this->assertCount($volumes, $this->docker->volumes);
        $this->assertSame(StorageOperationStatus::Done, $operation->fresh()->status);

        $projectId = (string) Str::ulid();

        $this->app->make(Dispatcher::class)->dispatchSync(new PrepareProjectVolume($projectId, $operation->id));

        $this->assertCount($volumes, $this->docker->volumes);
    }

    public function test_a_volume_of_that_name_with_wrong_labels_is_never_used_and_never_deleted(): void
    {
        $project = $this->preparing();
        $storage = $project->allVolumeStorages()->sole();

        $this->docker->volumes[] = new VolumeInspection($storage->location, '2026-12-09T09:24:16Z', [
            'journal.storage' => 'another',
        ]);

        $this->runJob($project);

        $operation = $project->allOperations()->sole();

        $this->assertSame(StorageOperationStatus::Failed, $operation->status);
        $this->assertStringContainsString($storage->location, $operation->outcome->get());
        $this->assertSame(ProjectStorageStatus::NotChecked, $storage->fresh()->status);
        $this->assertSame(1, $this->volumesNamed($storage->location));
    }

    public function test_work_still_running_after_a_restart_is_queued_again(): void
    {
        $project = $this->preparing();

        Bus::fake([PrepareProjectVolume::class]);

        $this->app->make(Dispatcher::class)->dispatchSync(new ResumeStorageWork());

        Bus::assertDispatched(
            PrepareProjectVolume::class,
            static fn (PrepareProjectVolume $job): bool => $job->projectId === $project->id,
        );
    }

    public function test_work_that_waits_is_queued_once_and_again_five_minutes_after_its_worker_was_killed(): void
    {
        $this->preparing();

        Queue::fake([PrepareProjectVolume::class]);

        $this->resumeWork();
        $this->resumeWork();
        Queue::assertPushedTimes(PrepareProjectVolume::class, 1);

        $this->travel(5)->minutes();
        $this->resumeWork();
        Queue::assertPushedTimes(PrepareProjectVolume::class, 2);
    }

    /**
     * Runs the minute's round that queues the work still to be done.
     */
    private function resumeWork(): void
    {
        $this->app->make(Dispatcher::class)->dispatchSync(new ResumeStorageWork());
    }

    /**
     * A project whose volume is written down and not made yet.
     */
    private function preparing(): Project
    {
        $this->actor();

        $this->docker = $this->agentsDocker();

        Queue::fake([PrepareProjectVolume::class]);

        $project = $this->projectWithRemote();

        $this->dispatch(new CreateProjectStorageCommand($project->id));

        return $project;
    }

    /**
     * @param  Project  $project
     * @return void
     */
    private function runJob(Project $project): void
    {
        $operation = $project->allOperations()->sole();

        $this->app->make(Dispatcher::class)->dispatchSync(new PrepareProjectVolume($project->id, $operation->id));
    }

    /**
     * How many volumes of that name the agents' Docker holds.
     */
    private function volumesNamed(string $name): int
    {
        return count(
            array_filter($this->docker->volumes, static fn (VolumeInspection $volume): bool => $volume->name === $name),
        );
    }

    /**
     * Leaves the work at the step, as a worker that stopped there.
     */
    #[WritesRecords('work a crashed worker left halfway; no command stops work at a step')]
    private function stopAtStep(StorageOperation $operation, int $step): void
    {
        $operation->forceFill(['progress' => $step])->save();
    }
}
