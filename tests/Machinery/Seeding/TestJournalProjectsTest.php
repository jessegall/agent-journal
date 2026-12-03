<?php

declare(strict_types=1);

namespace Tests\Machinery\Seeding;

use App\Projects\Enums\ProjectFolderStatus;
use App\Projects\Models\Project;
use App\Projects\Project\ProjectExportCatalogue;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\Seeding\TestJournal;
use Tests\TestCase;

/**
 * The test journal makes a project and gives it back, and exports folders as the installation's list names them.
 */
#[TestsMachinery(TestJournal::class)]
final class TestJournalProjectsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_made_project_is_given_back(): void
    {
        $project = $this->journal->owner()->createProject('Orchard');

        $this->assertSame([$project->id, 'Orchard'], [$this->journal->projectCalled('Orchard')->id, $project->label]);
    }

    public function test_a_ready_folder_is_a_verified_project_folder(): void
    {
        $folder = $this->journal->owner()->readyFolder('orchard', 'Orchard');

        $this->assertSame([ProjectFolderStatus::Ready, 'Orchard'], [$folder->status, Project::findForId($folder->project_id)->label]);
    }

    public function test_exported_folders_are_read_from_the_installation_list(): void
    {
        $this->journal->exportFolders(['orchard' => '/srv/orchard']);

        $this->assertSame('/srv/orchard', $this->app->make(ProjectExportCatalogue::class)->find('orchard')->get()->hostPath);
    }
}
