<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Seeding;

use App\Deprecated\Http\Pages\Projects\Resolvers\ProjectExportRefusalDataResolver;
use App\Deprecated\Installation\Contracts\AppContext;
use App\Deprecated\Projects\Enums\ProjectFolderStatus;
use App\Deprecated\Projects\Project\ProjectExportCatalogue;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\TestCase;

/**
 * The test journal makes a project and gives it back, exports folders as the installation's list names them, and
 * holds folders the owner asked for and the updater's refusal of them.
 */
#[TestsMachinery(TestJournal::class)]
final class TestJournalProjectsTest extends TestCase
{
    private const string REFUSAL = 'books is no directory';

    use RefreshHookDatabase;

    public function test_a_made_project_is_given_back(): void
    {
        $project = $this->journal->owner()->createProject('Orchard');

        $this->assertSame([$project->id, 'Orchard'], [$this->journal->projectCalled('Orchard')->id, $project->label]);
    }

    public function test_a_ready_folder_is_a_verified_project_folder(): void
    {
        $folder = $this->journal->owner()->readyFolder('orchard', 'Orchard');

        $this->assertSame([ProjectFolderStatus::Ready, 'Orchard'], [$folder->status, ProjectResolver::one($folder->project_id)->resolve()->label]);
    }

    public function test_a_linked_folder_is_a_project_on_another_machine(): void
    {
        $folder = $this->journal->owner()->linkedFolder('/Users/lee/tunler', 'lees-mac');

        $this->assertSame(['lees-mac', 'tunler'], [$folder->host_machine_name, ProjectResolver::one($folder->project_id)->resolve()->label]);
    }

    public function test_exported_folders_are_read_from_the_installation_list(): void
    {
        $this->journal->exportFolders(['orchard' => '/srv/orchard']);

        $this->assertSame('/srv/orchard', $this->app->make(ProjectExportCatalogue::class)->find('orchard')->get()->hostPath);
    }

    public function test_requested_folders_wait_for_the_updater(): void
    {
        $this->journal->requestFolders(['books' => '/home/lee/books']);

        $this->assertSame(['books'], array_map(fn ($export) => $export->id, $this->app->make(ProjectExportCatalogue::class)->waiting()));
    }

    public function test_a_refusal_of_the_requested_folders_is_read_back(): void
    {
        $this->journal->refuseRequestedFolders(self::REFUSAL);

        $this->assertSame(self::REFUSAL, $this->app->make(ProjectExportRefusalDataResolver::class)->resolve());
    }

    public function test_a_hosted_journal_says_so(): void
    {
        $this->journal->hostedAt('https://journal.example.com');

        $this->assertTrue($this->app->make(AppContext::class)->isHosted());
    }
}
