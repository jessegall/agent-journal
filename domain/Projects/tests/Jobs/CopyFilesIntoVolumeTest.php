<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Docker\Enums\VolumePurpose;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CopyProjectStorage\CopyProjectStorageCommand;
use Domain\Projects\Commands\MoveProjectStorage\MoveProjectStorageCommand;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\CopyFilesIntoVolume;
use Domain\Projects\Jobs\ResumeStorageWork;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use Tests\Drivers\SeenDocker;

#[Tests(CopyFilesIntoVolume::class)]
final class CopyFilesIntoVolumeTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_a_folder_is_copied_compared_and_then_the_project_points_at_its_volume(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->movingDocker();
        $folder = $project->getFolderStorage();

        $this->runMove($project, $folder->id, $docker, 0);

        $storage = $project->getStorage($folder->id);
        [$copy, $compare] = $this->copyContainersOf($docker);

        $this->assertSame('copy', $copy->environment['MODE']);
        $this->assertSame('/projects/atlas', $copy->mounts[0]->source);
        $this->assertTrue($copy->mounts[0]->isReadOnly);
        $this->assertSame('compare', $compare->environment['MODE']);
        $this->assertSame(StorageType::Volume, $storage->type);
        $this->assertSame($copy->mounts[1]->source, $storage->location);
        $this->assertSame(ProjectStorageStatus::Ready, $storage->status);
    }

    public function test_a_move_copies_the_current_files_into_a_new_volume_and_leaves_them_as_they_are(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->movingDocker();
        $folder = $project->getFolderStorage();

        $copied = $this->dispatch(new CopyProjectStorageCommand($project->id));
        $job = new CopyFilesIntoVolume($project->id, $copied->id);

        $job->handle($this->app->make(CommandBus::class));

        $stored = Project::query()->findOrFail($project->id);
        $target = $stored->getStorage($stored->getOperation($copied->id)->storage_id);
        [$copy] = $this->copyContainersOf($docker);

        $this->assertSame('/projects/atlas', $copy->mounts[0]->source);
        $this->assertSame($target->location, $copy->mounts[1]->source);
        $this->assertSame(VolumePurpose::Move, $target->purpose);
        $this->assertSame(ProjectStorageStatus::Ready, $target->status);
        $this->assertSame(StorageType::Folder, $folder->fresh()->type);
        $this->assertSame(VolumePurpose::Repository, $folder->fresh()->purpose);
    }

    public function test_a_copy_that_fails_keeps_the_folder(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->movingDocker();
        $folder = $project->getFolderStorage();

        $this->runMove($project, $folder->id, $docker, 1);

        $operation = $project->allOperations()->firstWhere('type', StorageOperationType::MoveIntoVolume);

        $this->assertSame(StorageOperationStatus::Failed, $operation->status);
        $this->assertSame(ProjectRefused::copyFailed()->getMessage(), $operation->outcome);
        $this->assertSame(StorageType::Folder, $project->getStorage($folder->id)->type);
        $this->assertSame('/projects/atlas', $project->getStorage($folder->id)->location);
    }

    public function test_the_sweep_moves_a_folder_left_in_the_shared_projects_folder(): void
    {
        $this->actor();

        $project = $this->readyProject();

        $this->movingDocker();

        $this->app->call([new ResumeStorageWork(), 'handle']);

        Bus::assertDispatched(CopyFilesIntoVolume::class);
        $this->assertTrue($project->allOperations()->contains('type', StorageOperationType::MoveIntoVolume));
    }

    /**
     * The containers that copied and compared the folder, in order.
     *
     * @param  SeenDocker  $docker
     * @return list<ContainerStart>
     */
    private function copyContainersOf(SeenDocker $docker): array
    {
        $copies = array_filter($docker->startedContainers, static fn (ContainerStart $start): bool => $start->image === 'journal-folder-copy');

        return array_values($copies);
    }

    /**
     * The agents' Docker, with room on its disk, whose containers end well.
     */
    private function movingDocker(): SeenDocker
    {
        Bus::fake([CopyFilesIntoVolume::class]);

        return $this->agentsDocker();
    }

    /**
     * Asks for the move and runs its job, with the Docker's containers then ending with the exit code.
     */
    private function runMove(Project $project, string $storageId, SeenDocker $docker, int $exitCode): void
    {
        $this->dispatch(new MoveProjectStorageCommand($project->id, $storageId));

        $docker->exitCode = $exitCode;

        $operation = $project->allOperations()->firstWhere('type', StorageOperationType::MoveIntoVolume);
        $job = new CopyFilesIntoVolume($project->id, $operation->id);

        $job->handle($this->app->make(CommandBus::class));
    }
}
