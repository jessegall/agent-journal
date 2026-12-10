<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Setups;

use App\Deprecated\Projects\Enums\ProjectExportAttemptStatus;
use App\Deprecated\Projects\Models\ProjectExportAttempt;
use App\Deprecated\Setups\Commands\ChooseSetupAction\ChooseSetupActionCommand;
use App\Deprecated\Setups\Commands\EnterSetups\EnterSetupsCommand;
use App\Deprecated\Setups\Commands\IssueSetupCommandLine\IssueSetupCommandLineCommand;
use App\Deprecated\Setups\Exceptions\SetupRefused;
use App\Deprecated\Setups\Models\SetupRun;
use App\Deprecated\Setups\WelcomeSetup;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The hosted welcome's local project step hands out a one-time command and waits on the folder it reports; a newer
 * command replaces the one before, and a page showing an older revision is refused.
 */
#[TestsCommand(IssueSetupCommandLineCommand::class)]
final class IssueSetupCommandLineTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_run_waits_on_the_folder_request_the_command_makes(): void
    {
        $run = $this->runAtLocalCommand();

        $attemptId = $this->journal->asOwner(new IssueSetupCommandLineCommand($run->id, 3, 'digest-1'))->get()->id;

        $run->refresh();
        $attempt = ProjectExportAttempt::query()->acrossActors()->findOrFail($attemptId);
        $this->assertSame([$attemptId, 4], [$run->wait_id, $run->revision]);
        $this->assertSame(ProjectExportAttemptStatus::Waiting, $attempt->status);
    }

    public function test_a_new_command_replaces_the_request_the_run_waited_on(): void
    {
        $run = $this->runAtLocalCommand();
        $first = $this->journal->asOwner(new IssueSetupCommandLineCommand($run->id, 3, 'digest-1'))->get()->id;

        $second = $this->journal->asOwner(new IssueSetupCommandLineCommand($run->id, 4, 'digest-2'))->get()->id;

        $this->assertSame($second, $run->refresh()->wait_id);
        $this->assertNotSame($first, $second);
    }

    public function test_a_page_showing_an_older_revision_is_refused(): void
    {
        $run = $this->runAtLocalCommand();

        $this->expectExceptionObject(SetupRefused::changedMeanwhile());

        $this->journal->asOwner(new IssueSetupCommandLineCommand($run->id, 1, 'digest-1'));
    }

    /**
     * The owner's hosted welcome run, moved on to the step that connects a local project.
     */
    private function runAtLocalCommand(): SetupRun
    {
        $this->journal->owner()->hostedAt('https://journal.example.com')->asOwner(new EnterSetupsCommand());
        $run = SetupRun::query()->acrossActors()->where('setup_key', WelcomeSetup::KEY)->firstOrFail();
        $this->journal->asOwner(new ChooseSetupActionCommand($run->id, 1, 'continue'));
        $this->journal->asOwner(new ChooseSetupActionCommand($run->id, 2, 'local'));

        return $run->refresh();
    }
}
