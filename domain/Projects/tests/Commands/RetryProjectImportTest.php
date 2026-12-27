<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\ImportProject\ImportProjectCommand;
use Domain\Projects\Commands\RetryProjectImport\RetryProjectImportCommand;
use Domain\Projects\Commands\UpdateStorageOperation\UpdateStorageOperationCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectVolume;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\StorageOperationResource;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RetryProjectImportCommand::class)]
final class RetryProjectImportTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_an_import_that_did_not_fail_is_not_tried_again(): void
    {
        $fill = $this->import();

        $this->expectExceptionObject(ProjectRefused::importNotFailed());

        $this->dispatch(new RetryProjectImportCommand($fill->projectId));
    }

    public function test_an_import_whose_source_is_gone_is_not_tried_again_and_gets_no_volume(): void
    {
        $fill = $this->import();

        $this->dispatch(
            new UpdateStorageOperationCommand($fill->projectId, $fill->id, UpdateStorageOperationData::failedWith()),
        );

        $this->assertThrows(
            fn () => $this->dispatch(new RetryProjectImportCommand($fill->projectId)),
            ProjectRefused::class,
        );

        $this->assertCount(1, Project::query()->findOrFail($fill->projectId)->allVolumeStorages());
    }

    /**
     * The work that fills a new project from its repository.
     */
    private function import(): StorageOperationResource
    {
        $this->actor();
        $this->agentsDocker();

        Bus::fake([PrepareProjectVolume::class]);

        $data = CreateProjectData::clonedFrom('https://github.com/acme/web.git', 'main');

        return $this->dispatch(new ImportProjectCommand($data));
    }
}
