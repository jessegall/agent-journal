<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateProjectStorage\CreateProjectStorageCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectVolume;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsApi;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use Tests\Drivers\SeenDocker;

#[Tests(CreateProjectStorageCommand::class)]
final class CreateProjectStorageTest extends EngineTestCase
{
    use SeedsStorage;

    private SeenDocker $docker;

    public function test_the_volume_and_its_work_are_written_down_before_docker_is_requested_and_the_work_is_queued(): void
    {
        $project = $this->projectWithoutFolder();

        Bus::fake([PrepareProjectVolume::class]);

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

        Bus::assertDispatched(PrepareProjectVolume::class);
    }

    public function test_a_link_code_nobody_used_goes_once_the_project_gets_a_volume(): void
    {
        $project = $this->projectWithoutFolder();

        Bus::fake([PrepareProjectVolume::class]);

        $this->assertTrue($project->hasLink());

        $this->dispatch(new CreateProjectStorageCommand($project->id));

        $this->assertFalse($project->fresh()->hasLink());
    }

    public function test_the_same_request_twice_gives_one_volume(): void
    {
        $project = $this->projectWithoutFolder();

        Bus::fake([PrepareProjectVolume::class]);

        $this->dispatch(new CreateProjectStorageCommand($project->id));
        $this->dispatch(new CreateProjectStorageCommand($project->id));

        $this->assertSame(1, $project->countVolumeStorages());
        $this->assertDatabaseCount('storage_operations', 1);
    }

    public function test_a_disk_without_the_capacity_refuses_and_says_how_much_is_missing(): void
    {
        config(['journal.projects.volume_bytes' => 50 * 1024 ** 3]);

        $project = $this->projectWithoutFolder();

        $this->expectExceptionObject(ProjectRefused::diskFull(50 * 1024 ** 3 - 44040192 * 1024));

        $this->dispatch(new CreateProjectStorageCommand($project->id));
    }

    public function test_of_two_requests_where_only_one_fits_the_second_is_refused(): void
    {
        config(['journal.projects.volume_bytes' => 30 * 1024 ** 3]);

        Bus::fake([PrepareProjectVolume::class]);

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

        $projects = $this->domain(ProjectsApi::class);
        $created = $projects->create(CreateProjectData::from(['name' => 'Atlas', 'folder' => '']));

        return $projects->findOrFail($created->id);
    }
}
