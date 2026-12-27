<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Options\Some;
use Domain\Projects\Commands\ImportProject\ImportProjectCommand;
use Domain\Projects\Commands\UpdateStorageOperation\UpdateStorageOperationCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Enums\ImportStatus;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Jobs\BringProjectFiles;
use Domain\Projects\Jobs\PrepareProjectVolume;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\StorageOperationResource;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BringProjectFiles::class)]
final class BringProjectFilesTest extends EngineTestCase
{
    use SeedsStorage;

    private const string REASON = 'volume-refused';

    private const string REMOTE = 'https://github.com/acme/web.git';

    public function test_it_waits_while_the_volume_is_made_and_starts_once_it_is(): void
    {
        $fill = $this->import();

        $this->bringFiles($fill);

        $this->assertSame(ImportStatus::Preparing, $this->importStatusOf($fill));

        Bus::fake([BringProjectFiles::class]);

        $this->prepareVolumeOf($fill);

        $this->assertSame(ImportStatus::Filling, $this->importStatusOf($fill));

        Bus::assertDispatched(
            BringProjectFiles::class,
            static fn (BringProjectFiles $job): bool => $job->operationId === $fill->id,
        );
    }

    public function test_an_import_whose_source_is_gone_fails_and_its_volume_is_not_used(): void
    {
        $fill = $this->import();

        $this->prepareVolumeOf($fill);
        $this->bringFiles($fill);

        $project = $this->projectOf($fill);

        $this->assertSame(ImportStatus::Failed, $this->importStatusOf($fill));
        $this->assertSame(__('projects.refused.import_source_gone'), $project->getOperation($fill->id)->outcome->get());
        $this->assertSame(ProjectStorageStatus::WaitingForFiles, $project->allVolumeStorages()->sole()->status);
        $this->assertFalse($project->hasReadySources());
    }

    public function test_a_volume_that_could_not_be_made_fails_the_import_with_why(): void
    {
        $fill = $this->import();
        $project = $this->projectOf($fill);
        $preparing = $project->getStorage($project->getOperation($fill->id)->storage_id)->firstVolumePreparation()->get();
        $data = UpdateStorageOperationData::failedWith(new Some(self::REASON));

        $this->dispatch(new UpdateStorageOperationCommand($project->id, $preparing->id, $data));

        $this->assertSame(ImportStatus::Failed, $this->importStatusOf($fill));
        $this->assertSame(self::REASON, $project->getOperation($fill->id)->outcome->get());
    }

    public function test_a_volume_made_after_the_import_failed_never_becomes_the_project_s_files(): void
    {
        $fill = $this->import();
        $data = UpdateStorageOperationData::failedWith(new Some(self::REASON));

        $this->dispatch(new UpdateStorageOperationCommand($fill->projectId, $fill->id, $data));
        $this->prepareVolumeOf($fill);
        $this->bringFiles($fill);

        $this->assertSame(self::REASON, $this->projectOf($fill)->getOperation($fill->id)->outcome->get());
        $this->assertFalse($this->projectOf($fill)->hasReadySources());
    }

    /**
     * The work that fills a new project from its repository; its volume is only written down until the test makes it.
     */
    private function import(): StorageOperationResource
    {
        $this->actor();
        $this->agentsDocker();

        Bus::fake([PrepareProjectVolume::class]);

        return $this->dispatch(new ImportProjectCommand(CreateProjectData::clonedFrom(self::REMOTE, 'main')));
    }

    /**
     * The project the work fills, as it stands now.
     */
    private function projectOf(StorageOperationResource $fill): Project
    {
        return Project::query()->findOrFail($fill->projectId);
    }

    /**
     * Runs the work that makes the volume of the import.
     */
    private function prepareVolumeOf(StorageOperationResource $fill): void
    {
        $project = $this->projectOf($fill);
        $preparing = $project->getStorage($project->getOperation($fill->id)->storage_id)->firstVolumePreparation()->get();

        $this->app->call(new PrepareProjectVolume($project->id, $preparing->id)->handle(...));
    }

    /**
     * Runs the work that brings the files.
     */
    private function bringFiles(StorageOperationResource $fill): void
    {
        $this->app->call(new BringProjectFiles($fill->projectId, $fill->id)->handle(...));
    }
}
