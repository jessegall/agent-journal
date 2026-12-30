<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\CreateProjectStorage\CreateProjectStorageCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectRepository;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateProjectStorageCommand::class)]
final class CreateProjectStorageTest extends EngineTestCase
{
    use SeedsStorage;

    private SeenDocker $docker;

    public function test_the_volume_and_its_work_are_written_down_before_docker_is_requested_and_the_work_is_queued(): void
    {
        $project = $this->projectWithoutFolder();

        Bus::fake([PrepareProjectRepository::class]);

        $this->dispatch(new CreateProjectStorageCommand($project->id));

        $storage = $project->allVolumeStorages()->sole();

        $this->assertStringStartsWith('journal-', $storage->location);
        $this->assertStringContainsString($storage->id, $storage->location);

        $this->assertDatabaseHas('storage_operations', [
            'storage_id' => $storage->id,
            'status' => 'running',
            'progress' => 0,
        ]);

        $this->assertFalse(collect($this->docker->volumes)->contains('name', $storage->location));

        Bus::assertDispatched(PrepareProjectRepository::class);
    }

    public function test_an_empty_folder_starts_a_repository_that_a_retry_can_make_again(): void
    {
        $project = $this->projectWithoutFolder();

        Bus::fake([PrepareProjectRepository::class]);

        $this->dispatch(new CreateProjectStorageCommand($project->id));

        $work = $project->allOperations()->sole();

        $this->assertSame(StorageOperationType::PrepareRepository, $work->type);

        Bus::assertDispatched(PrepareProjectRepository::class);
    }

    public function test_a_link_code_nobody_used_goes_once_the_project_gets_a_volume(): void
    {
        $project = $this->projectWithoutFolder();

        Bus::fake([PrepareProjectRepository::class]);

        $this->assertTrue($project->hasLink());

        $this->dispatch(new CreateProjectStorageCommand($project->id));

        $this->assertFalse($project->fresh()->hasLink());
    }

    public function test_the_same_request_twice_gives_one_volume(): void
    {
        $project = $this->projectWithoutFolder();

        Bus::fake([PrepareProjectRepository::class]);

        $this->dispatch(new CreateProjectStorageCommand($project->id));
        $this->dispatch(new CreateProjectStorageCommand($project->id));

        $this->assertSame(1, $project->countVolumeStorages());
        $this->assertDatabaseCount('storage_operations', 1);
    }

    public function test_a_disk_without_the_capacity_refuses_and_says_how_much_is_missing(): void
    {
        config(['projects.volume_bytes' => 50 * 1024 ** 3]);

        $project = $this->projectWithoutFolder();

        $this->expectExceptionObject(ProjectRefused::diskFull(50 * 1024 ** 3 - 44040192 * 1024));

        $this->dispatch(new CreateProjectStorageCommand($project->id));
    }

    public function test_of_two_requests_where_only_one_fits_the_second_is_refused(): void
    {
        config(['projects.volume_bytes' => 30 * 1024 ** 3]);

        Bus::fake([PrepareProjectRepository::class]);

        $first = $this->projectWithoutFolder();
        $second = $this->projectWithoutFolder();

        $this->dispatch(new CreateProjectStorageCommand($first->id));

        $this->expectException(ProjectRefused::class);

        try {
            $this->dispatch(new CreateProjectStorageCommand($second->id));
        } finally {
            $this->assertSame(0, $second->countVolumeStorages());
        }
    }

    /**
     * A project that waits for its folder, on the agents' Docker.
     */
    private function projectWithoutFolder(): Project
    {
        $this->actor();

        $this->docker = $this->agentsDocker();

        $created = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Atlas')));

        return Project::query()->findOrFail($created->id);
    }
}
