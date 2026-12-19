<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CopyProjectStorage\CopyProjectStorageCommand;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Enums\StoragePurpose;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\CopyFilesIntoVolume;
use Domain\Projects\Jobs\ResumeStorageWork;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Drivers\SeenDocker;

#[Tests(CopyFilesIntoVolume::class)]
final class CopyFilesIntoVolumeTest extends EngineTestCase
{
    use SeedsStorage;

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
        [$copy, $compare] = $this->copyContainersOf($docker);

        $this->assertSame('copy', $copy->environment->valueOf('MODE')->get());
        $this->assertTrue($copy->mounts[0]->isReadOnly);
        $this->assertSame('compare', $compare->environment->valueOf('MODE')->get());
        $this->assertSame('/projects/atlas', $copy->mounts[0]->source->get());
        $this->assertSame($target->location, $copy->mounts[1]->source->get());
        $this->assertSame(StoragePurpose::Move, $target->purpose);
        $this->assertSame(ProjectStorageStatus::Ready, $target->status);
        $this->assertSame(StorageType::Folder, $folder->fresh()->type);
        $this->assertSame(StoragePurpose::Repository, $folder->fresh()->purpose);
    }

    public function test_a_copy_that_fails_keeps_the_folder(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->movingDocker();
        $folder = $project->getFolderStorage();

        $copied = $this->dispatch(new CopyProjectStorageCommand($project->id));
        $job = new CopyFilesIntoVolume($project->id, $copied->id);

        $docker->exitCode = 1;

        $job->handle($this->app->make(CommandBus::class));

        $operation = Project::query()->findOrFail($project->id)->getOperation($copied->id);

        $this->assertSame(StorageOperationStatus::Failed, $operation->status);
        $this->assertSame(ProjectRefused::copyFailed()->getMessage(), $operation->outcome->get());
        $this->assertSame(StorageType::Folder, $project->getStorage($folder->id)->type);
        $this->assertSame('/projects/atlas', $project->getStorage($folder->id)->location);
    }

    public function test_the_copy_script_gives_every_file_to_the_agents_user(): void
    {
        $folder = sys_get_temp_dir().'/copy-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/source/docs");
        File::ensureDirectoryExists("{$folder}/target");

        File::put("{$folder}/source/docs/notes.md", 'Notes.');

        File::chmod("{$folder}/source/docs/notes.md", 0755);
        File::link('/nowhere', "{$folder}/source/dangling");

        $script = base_path('domain/Projects/resources/folder-copy/copy.sh');

        $environment = [
            'MODE' => 'copy',
            'SOURCE' => "{$folder}/source",
            'TARGET' => "{$folder}/target",
            'AGENT_OWNER' => '10001:10001',
        ];

        Process::env($environment)->run(['sh', $script])->throw();

        $this->assertSame(10001, fileowner("{$folder}/target/docs/notes.md"));
        $this->assertSame(10001, fileowner("{$folder}/target"));
        $this->assertTrue(is_executable("{$folder}/target/docs/notes.md"));
        $this->assertSame('/nowhere', readlink("{$folder}/target/dangling"));
    }

    public function test_the_compare_finds_a_file_that_lost_its_executable_bit(): void
    {
        $folder = sys_get_temp_dir().'/compare-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/source");
        File::ensureDirectoryExists("{$folder}/target");

        File::put("{$folder}/source/run.sh", 'echo run');
        File::put("{$folder}/target/run.sh", 'echo run');

        File::chmod("{$folder}/source/run.sh", 0755);
        File::chmod("{$folder}/target/run.sh", 0644);

        $script = base_path('domain/Projects/resources/folder-copy/copy.sh');

        $environment = [
            'MODE' => 'compare',
            'SOURCE' => "{$folder}/source",
            'TARGET' => "{$folder}/target",
        ];

        $result = Process::env($environment)->run(['sh', $script]);

        File::deleteDirectory($folder);

        $this->assertSame(1, $result->exitCode());
        $this->assertStringContainsString('run.sh', $result->output());
    }

    public function test_the_sweep_queues_a_copy_that_stopped_again_and_leaves_a_connected_folder_where_it_is(): void
    {
        $this->actor();

        $project = $this->readyProject();

        $this->movingDocker();

        $this->app->call([new ResumeStorageWork(), 'handle']);

        Bus::assertNotDispatched(CopyFilesIntoVolume::class);

        $copied = $this->dispatch(new CopyProjectStorageCommand($project->id));

        $this->app->call([new ResumeStorageWork(), 'handle']);

        Bus::assertDispatchedTimes(CopyFilesIntoVolume::class, 2);
        $this->assertSame($copied->id, $project->allOperations()->sole()->id);
    }

    /**
     * The containers that copied and compared the folder, in order.
     *
     * @param  SeenDocker  $docker
     * @return list<ContainerStart>
     */
    private function copyContainersOf(SeenDocker $docker): array
    {
        $copies = array_filter(
            $docker->startedContainers,
            static fn (ContainerStart $start): bool => $start->image === 'journal-folder-copy',
        );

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
}
