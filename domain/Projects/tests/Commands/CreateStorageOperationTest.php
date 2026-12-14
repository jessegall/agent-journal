<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateProjectStorage\CreateProjectStorageCommand;
use Domain\Projects\Commands\CreateStorageOperation\CreateStorageOperationCommand;
use Domain\Projects\Commands\UpdateStorageOperation\UpdateStorageOperationCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\CreateStorageOperationData;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectVolume;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsApi;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;

#[Tests(CreateStorageOperationCommand::class)]
final class CreateStorageOperationTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_a_volume_filled_from_outside_waits_for_its_files_until_that_work_ends_well(): void
    {
        $project = $this->projectWithVolume();

        $fill = $this->dispatch(new CreateStorageOperationCommand($project->id, $this->fillData()));
        $again = $this->dispatch(new CreateStorageOperationCommand($project->id, $this->fillData()));

        $this->prepareVolume($project);

        $this->assertSame($fill->id, $again->id);
        $this->assertSame(ProjectStorageStatus::WaitingForFiles, $project->allVolumeStorages()->sole()->status);

        $data = UpdateStorageOperationData::from([
            'status' => StorageOperationStatus::Done,
            'progress' => 1,
            'outcome' => '',
            'result' => StorageStepResultData::nothing(),
        ]);

        $this->dispatch(new UpdateStorageOperationCommand($project->id, $fill->id, $data));
        $this->dispatch(new UpdateStorageOperationCommand($project->id, $fill->id, $data));

        $this->assertSame(ProjectStorageStatus::Ready, $project->allVolumeStorages()->sole()->status);
    }

    public function test_a_project_without_a_volume_is_refused(): void
    {
        $this->actor();

        $this->agentsDocker();

        $project = $this->projectIn('');

        $this->expectExceptionObject(ProjectRefused::noVolume());

        $this->dispatch(new CreateStorageOperationCommand($project->id, $this->fillData()));
    }

    public function test_work_the_journal_does_itself_is_refused(): void
    {
        $project = $this->projectWithVolume();

        $this->expectExceptionObject(ProjectRefused::notOutsideWork());

        $this->dispatch(new CreateStorageOperationCommand($project->id, CreateStorageOperationData::from(['type' => StorageOperationType::Unlink])));
    }

    /**
     * The work of filling the volume from outside.
     */
    private function fillData(): CreateStorageOperationData
    {
        return CreateStorageOperationData::from(['type' => StorageOperationType::Fill]);
    }

    /**
     * A project with a volume being prepared.
     */
    private function projectWithVolume(): Project
    {
        $this->actor();

        $this->agentsDocker();

        Bus::fake([PrepareProjectVolume::class]);

        $projects = $this->domain(ProjectsApi::class);
        $created = $projects->create(CreateProjectData::from(['name' => 'Atlas', 'folder' => '']));

        $this->dispatch(new CreateProjectStorageCommand($created->id));

        return $projects->findOrFail($created->id);
    }

    /**
     * Runs the work that makes the project's volume.
     */
    private function prepareVolume(Project $project): void
    {
        $operation = $project->allOperations()->firstWhere('type', StorageOperationType::PrepareVolume);

        $job = new PrepareProjectVolume($project->id, $operation->id);

        $job->handle($this->app->make(CommandBus::class));
    }
}
