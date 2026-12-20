<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Options\None;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\ReconnectProjectStorage\ReconnectProjectStorageCommand;
use Domain\Projects\Commands\RecordStorageInspection\RecordStorageInspectionCommand;
use Domain\Projects\Data\ReconnectProjectStorageData;
use Domain\Projects\Data\RecordStorageInspectionData;
use Domain\Projects\Data\StorageInspectionData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\InspectFolder;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;

#[CommandTest(ReconnectProjectStorageCommand::class)]
final class ReconnectProjectStorageTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_a_missing_folder_at_its_new_path_waits_for_access_there(): void
    {
        $exports = $this->exportsFolder();
        $project = $this->projectWith(ProjectStorageStatus::Missing);
        $storage = $project->getFolderStorage();

        $this->reconnect($project, $storage, '/srv/work/atlas-moved');

        $reconnected = $storage->fresh();

        $this->assertSame('/srv/work/atlas-moved', $reconnected->location);
        $this->assertSame(ProjectStorageStatus::WaitingForAccess, $reconnected->status);

        $haystack = (string) file_get_contents("{$exports}/request.{$storage->id}");

        $this->assertStringContainsString(
            $storage->id,
            $haystack,
        );
    }

    public function test_a_changed_folder_in_the_shared_projects_folder_is_inspected_again(): void
    {
        config(['projects.host_folder' => '/projects']);

        Bus::fake([InspectFolder::class]);

        $project = $this->projectWith(ProjectStorageStatus::Changed, '/projects/atlas');
        $storage = $project->getFolderStorage();

        $this->reconnect($project, $storage, '/projects/atlas');

        $this->assertSame(ProjectStorageStatus::NotChecked, $storage->fresh()->status);

        Bus::assertDispatched(
            InspectFolder::class,
            static fn (InspectFolder $job): bool => $job->storageId === $storage->id,
        );
    }

    public function test_a_folder_is_refused_and_left_as_it_was_where_the_installation_has_no_host_folders(): void
    {
        $project = $this->projectWith(ProjectStorageStatus::Missing);
        $storage = $project->getFolderStorage();

        config(['projects.host_folders' => false]);

        $this->assertThrows(
            fn () => $this->reconnect($project, $storage, '/srv/work/atlas-moved'),
            ProjectRefused::class,
        );

        $kept = $storage->fresh();

        $this->assertSame('/srv/work/atlas', $kept->location);
        $this->assertSame(ProjectStorageStatus::Missing, $kept->status);
    }

    public function test_a_ready_folder_is_not_reconnected(): void
    {
        $project = $this->projectWith(ProjectStorageStatus::Ready);

        $this->expectException(ProjectRefused::class);

        $this->reconnect($project, $project->getFolderStorage(), '/srv/work/other');
    }

    /**
     * A project whose folder stands so.
     */
    private function projectWith(ProjectStorageStatus $status, string $folder = '/srv/work/atlas'): Project
    {
        $this->actor();

        $project = $this->projectIn($folder);
        $inspection = StorageInspectionData::of($project->getFolderStorage()->asResource(), $status, None::create());
        $data = RecordStorageInspectionData::new([$inspection]);

        $this->dispatch(new RecordStorageInspectionCommand($project->id, $data));

        return $project;
    }

    /**
     * Takes the folder again at that path.
     */
    private function reconnect(Project $project, ProjectStorage $storage, string $folder): void
    {
        $data = ReconnectProjectStorageData::new($folder);

        $this->dispatch(new ReconnectProjectStorageCommand($project->id, $storage->id, $data));
    }
}
