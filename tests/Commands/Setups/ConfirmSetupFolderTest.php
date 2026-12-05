<?php

declare(strict_types=1);

namespace Tests\Commands\Setups;

use App\Bus\Enums\CommandEntry;
use App\Projects\Commands\RecordProjectExportPath\RecordProjectExportPathCommand;
use App\Projects\Models\HostMachineFolder;
use App\Setups\Commands\ChooseSetupAction\ChooseSetupActionCommand;
use App\Setups\Commands\ConfirmSetupFolder\ConfirmSetupFolderCommand;
use App\Setups\Commands\IssueSetupCommandLine\IssueSetupCommandLineCommand;
use App\Setups\Commands\OfferSetups\OfferSetupsCommand;
use App\Setups\Exceptions\SetupRefused;
use App\Setups\Models\SetupRun;
use App\Setups\WelcomeSetup;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The folder the owner's machine reported for the setup's command becomes a project, and the run moves on to the
 * connected projects; a step that waits on nothing yet is refused.
 */
#[TestsCommand(ConfirmSetupFolderCommand::class)]
final class ConfirmSetupFolderTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_reported_folder_becomes_a_project_and_the_run_moves_on(): void
    {
        $run = $this->runAtLocalCommand();
        $this->journal->asOwner(new IssueSetupCommandLineCommand($run->id, 3, 'digest-1'));
        $report = new RecordProjectExportPathCommand('digest-1', '/Users/lee/tunler', 'lees-mac', null);
        $this->journal->runAsJournal(CommandEntry::FolderReport, 'folder report', $report);

        $this->journal->asOwner(new ConfirmSetupFolderCommand($run->id, 4));

        $run->refresh();
        $folder = HostMachineFolder::query()->acrossActors()->sole();
        $this->assertSame(['projects-connected', null], [$run->step_key, $run->wait_id]);
        $this->assertSame('/Users/lee/tunler', $folder->path);
    }

    public function test_a_step_that_waits_on_nothing_yet_is_refused(): void
    {
        $run = $this->runAtLocalCommand();

        $this->expectExceptionObject(SetupRefused::nothingAwaited());

        $this->journal->asOwner(new ConfirmSetupFolderCommand($run->id, 3));
    }

    /**
     * The owner's hosted welcome run, moved on to the step that connects a local project.
     */
    private function runAtLocalCommand(): SetupRun
    {
        $this->journal->owner()->hostedAt('https://journal.example.com')->asOwner(new OfferSetupsCommand());
        $run = SetupRun::query()->acrossActors()->where('setup_key', WelcomeSetup::KEY)->firstOrFail();
        $this->journal->asOwner(new ChooseSetupActionCommand($run->id, 1, 'continue'));
        $this->journal->asOwner(new ChooseSetupActionCommand($run->id, 2, 'local'));

        return $run->refresh();
    }
}
