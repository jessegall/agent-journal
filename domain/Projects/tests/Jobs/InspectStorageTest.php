<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Dtos\CreateProjectStorage;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Jobs\InspectFolder;
use Domain\Projects\Jobs\InspectStorage;
use Domain\Projects\Jobs\ReadFolderAccess;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Bus;

#[Tests(InspectStorage::class)]
final class InspectStorageTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_a_folder_docker_reaches_is_ready_with_the_space_of_its_disk(): void
    {
        config(['journal.projects.host_folder' => '/projects']);

        $this->actor();

        $this->agentsDocker();

        $storage = $this->checked($this->projectIn('/projects/atlas'))->getFolderStorage();

        $this->assertSame(ProjectStorageStatus::Ready, $storage->status);
        $this->assertSame(44040192 * 1024, $storage->free_bytes->get());
        $this->assertTrue($storage->checked_at->isDefined());
    }

    public function test_a_folder_that_left_the_shared_projects_folder_is_gone(): void
    {
        config(['journal.projects.host_folder' => '/projects']);

        $this->actor();

        $docker = $this->agentsDocker();

        $docker->missingSources = ['/projects/atlas'];

        $storage = $this->checked($this->projectIn('/projects/atlas'))->getFolderStorage();

        $this->assertSame(ProjectStorageStatus::Missing, $storage->status);
    }

    public function test_a_folder_the_server_gave_is_measured_where_the_agents_docker_has_it(): void
    {
        $this->actor();

        $docker = $this->agentsDocker();
        $project = $this->projectIn('');
        $storage = $this->givenFolder($project, '/srv/work/atlas');

        $this->checked($project);

        $this->assertSame(ProjectStorageStatus::Ready, $storage->fresh()->status);
        $this->assertSame("/srv/journal/project-exports/{$storage->id}", $docker->startedContainers[0]->mounts[0]->source);
    }

    public function test_a_folder_the_server_gave_that_docker_does_not_reach_is_not_checked(): void
    {
        $this->actor();

        $docker = $this->agentsDocker();
        $project = $this->projectIn('');
        $storage = $this->givenFolder($project, '/srv/work/atlas');

        $docker->missingSources = ["/srv/journal/project-exports/{$storage->id}"];

        $this->checked($project);

        $this->assertSame(ProjectStorageStatus::NotChecked, $storage->fresh()->status);
        $this->assertTrue($storage->fresh()->free_bytes->isEmpty());
    }

    public function test_a_folder_that_waits_for_the_server_keeps_waiting(): void
    {
        $this->actor();

        $docker = $this->agentsDocker();
        $project = $this->projectIn('');
        $storage = $this->waitingFolder($project, '/srv/work/atlas');

        $this->checked($project);

        $this->assertSame(ProjectStorageStatus::WaitingForAccess, $storage->fresh()->status);
        $this->assertSame([], $docker->startedContainers);
    }

    public function test_a_volume_is_only_ready_with_the_labels_it_was_made_with(): void
    {
        $this->actor();

        $docker = $this->agentsDocker();
        $project = $this->projectIn('/projects/atlas');
        $volume = $project->createStorage(CreateProjectStorage::of(StorageType::Volume, 'journal-atlas'));

        $this->assertSame(ProjectStorageStatus::Missing, $this->statusOfVolume($project));

        $docker->volumes = [$this->volumeOfInstallation('journal-atlas', ['journal.storage' => 'another'])];

        $this->assertSame(ProjectStorageStatus::Changed, $this->statusOfVolume($project));

        $labels = [
            'journal.storage' => $volume->id,
            'journal.generation' => $volume->generation,
        ];

        $docker->volumes = [$this->volumeOfInstallation('journal-atlas', $labels)];

        $this->assertSame(ProjectStorageStatus::Ready, $this->statusOfVolume($project));
    }

    /**
     * Where the project's volume stands after an inspection.
     */
    private function statusOfVolume(Project $project): ProjectStorageStatus
    {
        return $this->checked($project)->allStorages()->last()->status;
    }

    /**
     * A folder of the project that the server gave, as the folder access script writes it down.
     */
    private function givenFolder(Project $project, string $folder): ProjectStorage
    {
        $exports = $this->exportsFolder();
        $storage = $this->waitingFolder($project, $folder);

        file_put_contents("{$exports}/bound.list", "{$storage->id} 16777220:1234 {$folder}\n");

        Bus::fake([InspectFolder::class]);

        $this->app->make(Dispatcher::class)->dispatchSync(new ReadFolderAccess());

        return $storage->fresh();
    }

    /**
     * The project after its files were checked.
     */
    private function checked(Project $project): Project
    {
        $this->app->make(Dispatcher::class)->dispatchSync(new InspectStorage($project->id));

        return $project->fresh();
    }
}
