<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\ReserveImportDestination\ReserveImportDestinationCommand;
use Domain\Projects\Commands\UpdateStorageOperation\UpdateStorageOperationCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Enums\ImportDestinationStatus;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Jobs\PrepareProjectVolume;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsApi;
use Domain\Projects\Resources\StorageOperationResource;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;

#[CommandTest(ReserveImportDestinationCommand::class)]
final class ReserveImportDestinationTest extends EngineTestCase
{
    use SeedsStorage;

    /**
     * The reason.
     */
    private const string REASON = 'volume-refused';

    public function test_a_volume_filled_from_outside_waits_for_its_files_until_that_work_ends_well(): void
    {
        $project = $this->project();
        $projects = $this->domain(ProjectsApi::class);

        $fill = $this->dispatch(new ReserveImportDestinationCommand($project->id));
        $preparing = $projects->importDestinationOf($project->id, $fill->id);

        $this->assertSame(ImportDestinationStatus::Preparing, $preparing->status);

        $this->prepareVolumeOf($project, $fill);

        $volume = $project->allVolumeStorages()->sole();
        $destination = $projects->importDestinationOf($project->id, $fill->id);

        $this->assertSame(ProjectStorageStatus::WaitingForFiles, $volume->status);
        $this->assertSame(ImportDestinationStatus::WaitingForFiles, $destination->status);
        $this->assertSame($volume->location, $destination->location);

        $projects->completeImportFill($project->id, $fill->id);

        $this->assertSame(ProjectStorageStatus::Ready, $project->allVolumeStorages()->sole()->status);
    }

    public function test_a_volume_that_could_not_be_made_fails_the_work_of_filling_it_with_why(): void
    {
        $project = $this->project();
        $fill = $this->dispatch(new ReserveImportDestinationCommand($project->id));
        $preparing = $project->firstVolumePreparationOf($project->getOperation($fill->id)->storage_id)->get();
        $data = UpdateStorageOperationData::failedWith(new Some(self::REASON));

        $this->dispatch(new UpdateStorageOperationCommand($project->id, $preparing->id, $data));

        $destination = $this->domain(ProjectsApi::class)->importDestinationOf($project->id, $fill->id);

        $this->assertSame(ImportDestinationStatus::Failed, $destination->status);
        $this->assertSame(self::REASON, $destination->outcome->get());
        $this->assertSame(StorageOperationStatus::Failed, $project->getOperation($fill->id)->status);
    }

    public function test_a_failed_import_s_volume_made_later_never_becomes_the_project_s_files(): void
    {
        $project = $this->project();
        $fill = $this->dispatch(new ReserveImportDestinationCommand($project->id));

        $this->domain(ProjectsApi::class)->failImportFill($project->id, $fill->id, self::REASON);

        $this->prepareVolumeOf($project, $fill);

        $this->assertSame(ProjectStorageStatus::WaitingForFiles, $project->allVolumeStorages()->sole()->status);
        $this->assertFalse($project->hasReadySources());
    }

    public function test_each_try_gets_a_new_volume_and_the_first_one_stays(): void
    {
        $project = $this->project();

        $first = $this->dispatch(new ReserveImportDestinationCommand($project->id));

        $this->prepareVolumeOf($project, $first);

        $second = $this->dispatch(new ReserveImportDestinationCommand($project->id));

        $this->prepareVolumeOf($project, $second);

        $projects = $this->domain(ProjectsApi::class);
        $firstVolume = $projects->importDestinationOf($project->id, $first->id)->location;
        $secondVolume = $projects->importDestinationOf($project->id, $second->id)->location;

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
        $created = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Atlas')));

        return Project::query()->findOrFail($created->id);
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
