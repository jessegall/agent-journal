<?php

declare(strict_types=1);

namespace Tests\Commands\Projects;

use App\Bus\Enums\CommandEntry;
use App\Projects\Commands\ConfirmProjectExportAttempt\ConfirmProjectExportAttemptCommand;
use App\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;
use App\Projects\Commands\RecordProjectExportPath\RecordProjectExportPathCommand;
use App\Projects\Dtos\ProjectExport;
use App\Projects\Enums\ProjectExportAttemptStatus;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\HostMachineFolder;
use App\Projects\Models\Project;
use App\Projects\Models\ProjectExportAttempt;
use App\Projects\Project\ProjectExportCatalogue;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner confirms the folder a command reported: it is asked for under an id its name gives, a number added when
 * that id is taken, and the request ends confirmed; a request that reported nothing yet, or a folder linked already, is
 * refused.
 */
#[TestsCommand(ConfirmProjectExportAttemptCommand::class)]
final class ConfirmProjectExportAttemptTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->askFolders(['my-shop' => '/srv/old/my shop']);
    }

    public function test_the_reported_folder_is_asked_for_under_a_free_id_its_name_gives(): void
    {
        $attemptId = $this->reported('/home/lee/My Shop');

        $this->journal->asOwner(new ConfirmProjectExportAttemptCommand($attemptId));

        $waiting = array_map(
            fn (ProjectExport $export) => [$export->id, $export->hostPath],
            $this->app->make(ProjectExportCatalogue::class)->waiting(),
        );
        $this->assertContains(['my-shop-2', '/home/lee/My Shop'], $waiting);
        $this->assertSame(
            ProjectExportAttemptStatus::Confirmed,
            ProjectExportAttempt::query()->acrossActors()->findOrFail($attemptId)->status,
        );
    }

    public function test_a_folder_on_another_computer_becomes_a_project_linked_to_that_computer(): void
    {
        $attemptId = $this->reported('/Users/lee/tunler', 'lees-mac');

        $this->journal->asOwner(new ConfirmProjectExportAttemptCommand($attemptId));

        $folder = HostMachineFolder::query()->acrossActors()->sole();
        $this->assertSame(['lees-mac', '/Users/lee/tunler'], [$folder->host_machine_name, $folder->path]);
        $this->assertSame('tunler', Project::query()->findOrFail($folder->project_id)->label);
        $waiting = $this->app->make(ProjectExportCatalogue::class)->waiting();
        $this->assertNotContains('/Users/lee/tunler', array_column($waiting, 'hostPath'));
    }

    public function test_a_request_that_reported_nothing_is_refused(): void
    {
        $attemptId = $this->journal->asOwner(new IssueProjectExportAttemptCommand('digest-1', null));

        $this->expectExceptionObject(ProjectFolderRefused::attemptEnded());

        $this->journal->asOwner(new ConfirmProjectExportAttemptCommand($attemptId));
    }

    public function test_a_folder_that_is_linked_already_is_refused(): void
    {
        $attemptId = $this->reported('/srv/old/my shop');

        $this->expectExceptionObject(ProjectFolderRefused::folderLinked('my-shop'));

        $this->journal->asOwner(new ConfirmProjectExportAttemptCommand($attemptId));
    }

    private function reported(string $path, string|null $hostMachineName = null): string
    {
        $attemptId = $this->journal->asOwner(new IssueProjectExportAttemptCommand('digest-1', null));
        $report = new RecordProjectExportPathCommand('digest-1', $path, $hostMachineName, null);
        $this->journal->runAsJournal(CommandEntry::FolderReport, 'folder report', $report);

        return $attemptId;
    }
}
