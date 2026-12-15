<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Docker\Enums\VolumePurpose;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\FakeSecretStorage;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Commands\RestoreProjectLeftover\RestoreProjectLeftoverCommand;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\RemoveProjectLeftover;
use Domain\Projects\Jobs\RestoreBackupIntoVolume;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBackup;
use Domain\Projects\Models\ProjectLeftover;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;

#[CommandTest(RestoreProjectLeftoverCommand::class)]
final class RestoreProjectLeftoverTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_the_newest_backup_of_a_deleted_project_becomes_a_new_project_under_its_old_name(): void
    {
        $this->actor();

        $secrets = $this->fakeSecrets();
        [$leftover, $backup] = $this->deletedProjectWithBackup($secrets);

        Bus::fake([RestoreBackupIntoVolume::class]);

        $restored = $this->dispatch(new RestoreProjectLeftoverCommand($leftover->id));
        $project = Project::query()->findOrFail($restored->id);
        $copy = $project->allBackups()->sole();
        $operation = $project->allOperations()->sole();

        $this->assertSame($leftover->project_name, $project->name);
        $this->assertNotSame($leftover->project_id, $project->id);
        $this->assertSame($backup->location->get(), $copy->location->get());
        $this->assertTrue($secrets->holds($copy->key_reference->get()));
        $this->assertSame(StorageOperationType::Restore, $operation->type);
        $this->assertSame(VolumePurpose::Repository, $project->getStorage($operation->storage_id)->purpose);
        Bus::assertDispatched(RestoreBackupIntoVolume::class, static fn (RestoreBackupIntoVolume $job): bool => $job->operationId === $operation->id);
    }

    public function test_a_backup_whose_key_cannot_be_read_makes_no_project(): void
    {
        $this->actor();

        $secrets = $this->fakeSecrets();
        [$leftover, $backup] = $this->deletedProjectWithBackup($secrets);

        $secrets->erase($backup->key_reference->get());

        $this->expectException(ProjectRefused::class);

        try {
            $this->dispatch(new RestoreProjectLeftoverCommand($leftover->id));
        } finally {
            $this->assertDatabaseCount('projects', 0);
        }
    }

    /**
     * A project with a written backup, deleted; what is left of it, and the backup as it was.
     *
     * @param  FakeSecretStorage  $secrets
     * @return array{0: ProjectLeftover, 1: ProjectBackup}
     */
    private function deletedProjectWithBackup(FakeSecretStorage $secrets): array
    {
        $project = $this->readyProject();
        $backup = $this->writtenBackup($project, $secrets);

        Bus::fake([RemoveProjectLeftover::class]);

        $deleted = $this->dispatch(new DeleteProjectCommand($project->id, DeleteProjectData::from([])));

        return [
            ProjectLeftover::query()->findOrFail($deleted->id),
            $backup,
        ];
    }
}
