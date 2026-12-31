<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\RetryProjectRepository\RetryProjectRepositoryCommand;
use Domain\Projects\Commands\UpdateStorageOperation\UpdateStorageOperationCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectRepository;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RetryProjectRepositoryCommand::class)]
final class RetryProjectRepositoryTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_a_repository_that_failed_is_made_again_in_the_same_volume(): void
    {
        $project = $this->creating();
        $failed = $project->allOperations()->sole();

        $this->dispatch(
            new UpdateStorageOperationCommand($project->id, $failed->id, UpdateStorageOperationData::failedWith()),
        );

        $retry = $this->dispatch(new RetryProjectRepositoryCommand($project->id));

        $storage = $project->fresh()->allVolumeStorages()->sole();

        $this->assertSame($failed->storage_id, $retry->storageId);
        $this->assertSame(StorageOperationStatus::Running, $retry->status);
        $this->assertSame(ProjectStorageStatus::NotChecked, $storage->status);

        Bus::assertDispatched(
            PrepareProjectRepository::class,
            static fn (PrepareProjectRepository $job): bool => $job->operationId === $retry->id,
        );
    }

    public function test_a_repository_that_did_not_fail_is_not_made_again(): void
    {
        $project = $this->creating();

        $this->expectExceptionObject(ProjectRefused::repositoryNotFailed());

        $this->dispatch(new RetryProjectRepositoryCommand($project->id));
    }

    /**
     * A new project whose repository is being made.
     */
    private function creating(): Project
    {
        $this->actor();

        $this->agentsDocker();

        Bus::fake([PrepareProjectRepository::class]);

        $created = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Garden planner', true)));

        return Project::query()->findOrFail($created->id);
    }
}
