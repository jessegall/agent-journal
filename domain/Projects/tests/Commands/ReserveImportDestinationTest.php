<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\ReserveImportDestination\ReserveImportDestinationCommand;
use Domain\Projects\Commands\UpdateStorageOperation\UpdateStorageOperationCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Jobs\PrepareProjectVolume;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsApi;
use Domain\Projects\Resources\StorageOperationResource;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;

#[Tests(ReserveImportDestinationCommand::class)]
final class ReserveImportDestinationTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_a_volume_filled_from_outside_waits_for_its_files_until_that_work_ends_well(): void
    {
        $project = $this->project();

        $fill = $this->dispatch(new ReserveImportDestinationCommand($project->id));

        $this->assertTrue($this->domain(ProjectsApi::class)->importDestinationOf($project->id, $fill->id)->isEmpty());

        $this->prepareVolumeOf($project, $fill);

        $volume = $project->allVolumeStorages()->sole();

        $this->assertSame(ProjectStorageStatus::WaitingForFiles, $volume->status);
        $this->assertSame($volume->location, $this->domain(ProjectsApi::class)->importDestinationOf($project->id, $fill->id)->get());

        $data = UpdateStorageOperationData::from([
            'status' => StorageOperationStatus::Done,
            'progress' => 1,
            'outcome' => '',
            'result' => StorageStepResultData::nothing(),
        ]);

        $this->dispatch(new UpdateStorageOperationCommand($project->id, $fill->id, $data));

        $this->assertSame(ProjectStorageStatus::Ready, $project->allVolumeStorages()->sole()->status);
    }

    public function test_each_try_gets_a_volume_of_its_own_and_the_earlier_one_is_left_as_it_is(): void
    {
        $project = $this->project();

        $first = $this->dispatch(new ReserveImportDestinationCommand($project->id));

        $this->prepareVolumeOf($project, $first);

        $second = $this->dispatch(new ReserveImportDestinationCommand($project->id));

        $this->prepareVolumeOf($project, $second);

        $projects = $this->domain(ProjectsApi::class);
        $firstVolume = $projects->importDestinationOf($project->id, $first->id)->get();
        $secondVolume = $projects->importDestinationOf($project->id, $second->id)->get();

        $this->assertNotSame($firstVolume, $secondVolume);
        $this->assertCount(2, $project->allVolumeStorages());
    }

    /**
     * A project whose volumes are only written down until the test makes them.
     */
    private function project(): Project
    {
        $this->actor();

        $this->agentsDocker();

        Bus::fake([PrepareProjectVolume::class]);

        $projects = $this->domain(ProjectsApi::class);
        $created = $projects->create(CreateProjectData::from(['name' => 'Atlas', 'folder' => '']));

        return $projects->findOrFail($created->id);
    }

    /**
     * Runs the work that makes the volume the fill belongs to.
     */
    private function prepareVolumeOf(Project $project, StorageOperationResource $fill): void
    {
        $storageId = $project->getOperation($fill->id)->storage_id;
        $preparing = $project->firstVolumePreparationOf($storageId)->get();

        new PrepareProjectVolume($project->id, $preparing->id)->handle($this->app->make(CommandBus::class));
    }
}
