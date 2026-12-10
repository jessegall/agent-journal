<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Projects;

use App\Deprecated\Http\Handover\OneTimeCode;
use App\Deprecated\Projects\Commands\ConfirmProjectExportAttempt\ConfirmProjectExportAttemptCommand;
use App\Deprecated\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;
use App\Deprecated\Projects\Commands\RecordProjectExportPath\RecordProjectExportPathCommand;
use App\Deprecated\Projects\Data\ConfirmedProjectExport;
use App\Deprecated\Projects\Dtos\ProjectExport;
use App\Deprecated\Projects\Enums\ProjectExportAttemptStatus;
use App\Deprecated\Projects\Exceptions\ProjectFolderRefused;
use App\Deprecated\Projects\Project\ProjectExportCatalogue;
use App\Deprecated\Resolvers\Projects\ProjectExportAttemptResolver;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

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

        $this->journal->owner()->requestFolders(['my-shop' => '/srv/old/my shop']);
    }

    public function test_the_reported_folder_is_requested_for_under_a_free_id_its_name_gives(): void
    {
        $folder = '/home/lee/My Shop';
        $attemptId = $this->reported($folder);

        $export = $this->journal->asOwner(new ConfirmProjectExportAttemptCommand($attemptId))->get();
        $this->assertEquals(ConfirmedProjectExport::requested('my-shop-2'), $export);
        $waiting = array_map(
            fn (ProjectExport $export) => [$export->id, $export->hostPath],
            $this->app->make(ProjectExportCatalogue::class)->waiting(),
        );
        $this->assertContains(['my-shop-2', $folder], $waiting);
        $actual = ProjectExportAttemptResolver::one($attemptId)->resolve()->status;
        $this->assertSame(
            ProjectExportAttemptStatus::Confirmed,
            $actual,
        );
    }

    public function test_a_folder_on_another_machine_becomes_a_project_linked_to_that_machine(): void
    {
        $attemptId = $this->reported('/Users/lee/tunler', 'lees-mac');

        $confirmation = $this->journal->asOwner(new ConfirmProjectExportAttemptCommand($attemptId))->get();
        $this->assertNotNull($confirmation->projectId);
        $project = ProjectResolver::one($confirmation->projectId)->resolve();
        $folder = $project->linkedFolder()->sole();
        $this->assertEquals(ConfirmedProjectExport::linked($folder->project_id), $confirmation);
        $this->assertSame(['lees-mac', '/Users/lee/tunler'], [$folder->host_machine_name, $folder->path]);
        $this->assertSame('tunler', $project->label);
        $waiting = $this->app->make(ProjectExportCatalogue::class)->waiting();
        $this->assertNotContains('/Users/lee/tunler', array_column($waiting, 'hostPath'));
    }

    public function test_a_request_that_reported_nothing_is_refused(): void
    {
        $attemptId = $this->journal->asOwner(new IssueProjectExportAttemptCommand('digest-1'))->get()->id;

        $this->expectExceptionObject(ProjectFolderRefused::attemptEnded());

        $this->journal->asOwner(new ConfirmProjectExportAttemptCommand($attemptId));
    }

    public function test_a_folder_that_is_linked_already_is_refused(): void
    {
        $attemptId = $this->reported('/srv/old/my shop');

        $this->expectExceptionObject(ProjectFolderRefused::folderLinked('my-shop'));

        $this->journal->asOwner(new ConfirmProjectExportAttemptCommand($attemptId));
    }

    public function test_a_link_key_cannot_be_used_to_confirm_another_folder(): void
    {
        $key = 'existing-host-folder-key';
        $this->journal->linkedFolder('/Users/lee/original', 'lees-mac', $key);
        $digest = $this->app->make(OneTimeCode::class)->digestOf($key);
        $attempt = $this->reported('/Users/lee/different', 'lees-mac', $digest);

        $this->expectExceptionObject(ProjectFolderRefused::keyBelongsToAnotherFolder());

        $this->journal->asOwner(new ConfirmProjectExportAttemptCommand($attempt));
    }

    private function reported(
        string $path,
        string|null $hostMachineName = null,
        string|null $folderKeyDigest = null,
    ): string {
        $attemptId = $this->journal->asOwner(new IssueProjectExportAttemptCommand('digest-1'))->get()->id;
        $report = new RecordProjectExportPathCommand('digest-1', $path, $hostMachineName, $folderKeyDigest);
        $this->journal->asSystem($report, 'folder report');

        return $attemptId;
    }
}
