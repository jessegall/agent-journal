<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Jobs\InspectStorage;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Contracts\Bus\Dispatcher;

#[Tests(InspectStorage::class)]
final class InspectStorageTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_a_folder_docker_reaches_is_ready_with_the_space_of_its_disk(): void
    {
        $this->actor();

        $this->agentsDocker();

        $storage = $this->checked($this->projectIn('/projects/atlas'))->getFolderStorage();

        $this->assertSame(ProjectStorageStatus::Ready, $storage->status);
        $this->assertSame(44040192 * 1024, $storage->free_bytes->get());
        $this->assertTrue($storage->checked_at->isDefined());
    }

    public function test_a_folder_that_left_the_shared_projects_folder_is_gone_and_one_elsewhere_is_not_checked(): void
    {
        config(['journal.projects.host_folder' => '/projects']);

        $this->actor();

        $docker = $this->agentsDocker();

        $docker->missingSources = [
            '/projects/atlas',
            '/Users/someone/atlas',
        ];

        $shared = $this->checked($this->projectIn('/projects/atlas'))->getFolderStorage();
        $elsewhere = $this->checked($this->projectIn('/Users/someone/atlas'))->getFolderStorage();

        $this->assertSame(ProjectStorageStatus::Missing, $shared->status);
        $this->assertSame(ProjectStorageStatus::NotChecked, $elsewhere->status);
        $this->assertTrue($elsewhere->free_bytes->isEmpty());
    }

    public function test_a_volume_is_only_ready_with_the_labels_it_was_made_with(): void
    {
        $this->actor();

        $docker = $this->agentsDocker();
        $project = $this->projectIn('/projects/atlas');
        $volume = $project->createStorage(StorageType::Volume, 'journal-atlas');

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
     * The project after its files were checked.
     */
    private function checked(Project $project): Project
    {
        $this->app->make(Dispatcher::class)->dispatchSync(new InspectStorage($project->id));

        return $project->fresh();
    }
}
