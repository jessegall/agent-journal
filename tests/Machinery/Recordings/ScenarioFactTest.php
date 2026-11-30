<?php

declare(strict_types=1);

namespace Tests\Machinery\Recordings;

use App\Bus\Contracts\CommandBus;
use App\Hosts\Commands\MakeHostFolder\MakeHostFolderCommand;
use App\Models\Accounts\SignInAttempt;
use App\Models\Runs\ProcessOutput;
use App\Processes\Commands\ReadNumberedOutput\ReadNumberedOutputCommand;
use App\Processes\Enums\OutputStream;
use App\Processes\Enums\RunLogicalResult;
use App\Processes\Enums\RunResultSource;
use App\Processes\RunOutcomes;
use App\Processes\Values\PartKey;
use App\Sessions\Commands\EndStoppedSession\EndStoppedSessionCommand;
use App\Support\Recordings\Scenarios\Enums\ScenarioFact;
use App\Support\Recordings\Scenarios\Exceptions\ScenarioStuck;
use App\Support\Recordings\Scenarios\Scenario;
use App\Support\Recordings\Scenarios\ScenarioPlayer;
use App\Support\Recordings\Scenarios\ScenarioRun;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * Each fact answers only yes or no for the run as the journal holds it now: an installer that exited 0 with a host
 * enrolled is installed, a sign-in just started shows no challenge yet, and a session still running is not stopped.
 */
#[TestsMachinery(ScenarioFact::class)]
#[Group('end-to-end')]
final class ScenarioFactTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
    }

    public function test_installed_needs_the_installer_to_exit_0_and_a_host_enrolled(): void
    {
        $run = $this->runOf([]);
        $before = ScenarioFact::Installed->isReached($run);
        $run->holdInstallerExit(1);
        $this->journal->enrollHost('Mac', [base_path()]);
        $failed = ScenarioFact::Installed->isReached($run);
        $run->holdInstallerExit(0);

        $this->assertSame([false, false, true], [$before, $failed, ScenarioFact::Installed->isReached($run)]);
    }

    public function test_a_sign_in_just_started_shows_no_challenge_and_is_not_signed_in(): void
    {
        $this->journal->beginSignIn('Claude', 'claude-code');
        $run = $this->runOf([]);
        $run->holdSignInAttempt($this->journal->signInCalled('Claude'));

        $this->assertSame(
            [false, false],
            [ScenarioFact::ChallengeShown->isReached($run), ScenarioFact::SignedIn->isReached($run)],
        );
    }

    public function test_a_play_stuck_on_a_sign_in_names_where_its_attempt_stands(): void
    {
        $this->journal->beginSignIn('Claude', 'claude-code');
        $run = $this->runOf([]);
        $run->holdSignInAttempt($this->journal->signInCalled('Claude'));
        $status = SignInAttempt::query()->findOrFail($this->journal->signInCalled('Claude'))->status->value;

        $stuck = ScenarioStuck::at($run, ScenarioFact::SignedIn, 30)->getMessage();

        $this->assertStringContainsString($run->scenario->name, $stuck);
        $this->assertStringContainsString(ScenarioFact::SignedIn->value, $stuck);
        $this->assertStringContainsString($status, $stuck);
    }

    public function test_a_running_session_is_not_stopped_and_its_turn_has_not_ended(): void
    {
        $this->journal->idleAgent('Coder')->startSession('Coder', 'Coder');
        $run = $this->runOf(['Coder' => $this->journal->agentCalled('Coder')->id]);
        $run->agentNamed('Coder');

        $this->assertSame(
            [false, false, false],
            [
                ScenarioFact::Stopped->isReached($run),
                ScenarioFact::TurnEnded->isReached($run),
                ScenarioFact::Interrupted->isReached($run),
            ],
        );
    }

    public function test_output_read_waits_until_the_agent_reads_a_numbered_output_after_it_ended(): void
    {
        $this->journal->agent('Coder')->actAs('Coder')
            ->processRun('Build', 'cat composer.json')
            ->runningPart('Build', new PartKey(1, 1, 'cat'))
            ->outputNumbered('Build');
        $run = $this->runOf(['Coder' => $this->journal->agentCalled('Coder')->id]);
        $run->agentNamed('Coder');
        $number = (int) ProcessOutput::findOfRun($this->journal->processRunCalled('Build')->id)?->number;
        $bus = $this->app->make(CommandBus::class);
        $bus->run(new ReadNumberedOutputCommand($number, OutputStream::Stdout, 5));
        $whileRunning = ScenarioFact::OutputRead->isReached($run);

        $this->app->make(RunOutcomes::class)->record(
            $this->journal->processRunCalled('Build'),
            RunLogicalResult::Succeeded,
            RunResultSource::Signed,
        );
        $this->travel(1)->seconds();
        $bus->run(new ReadNumberedOutputCommand($number, OutputStream::Stdout, 5));

        $this->assertSame([false, true], [$whileRunning, ScenarioFact::OutputRead->isReached($run)]);
    }

    public function test_an_ended_session_gives_the_journal_s_own_reason_and_a_running_one_none(): void
    {
        $this->journal->idleAgent('Coder')->startSession('Coder', 'Coder');
        $agent = $this->journal->agentCalled('Coder');
        $run = $this->runOf(['Coder' => $agent->id]);
        $run->agentNamed('Coder');
        $running = $run->endReason();

        $this->journal->asOwner(new EndStoppedSessionCommand($agent->id, (string) $agent->current_session_id));

        $this->assertSame([null, 'stopped with no process running'], [$running, $run->endReason()]);
    }

    public function test_a_wait_for_instruction_answers_can_continue_after_the_session_ends(): void
    {
        $this->journal->enrollHost('Mac', [base_path()])->idleAgent('Coder')->startSession('Coder', 'Coder');
        $agent = $this->journal->agentCalled('Coder');
        $file = '{"steps":[{"do":"wait-for","fact":"instructions-answered","seconds":0}]}';
        $scenario = Scenario::read('claude-code/cleanup', $file);
        $run = new ScenarioRun($scenario, $this->journal->ownerUser(), ['Coder' => $agent->id], 'journal-runner@sha256:1');
        $run->agentNamed('Coder');
        $this->journal->asOwner(new EndStoppedSessionCommand($agent->id, (string) $agent->current_session_id));
        $hostId = $this->journal->hostCalled('Mac')->hostId;
        $this->journal->asSystem(new MakeHostFolderCommand($hostId, 'cleanup', 'scenario-cleanup'));

        $this->expectExceptionObject(ScenarioStuck::at($run, ScenarioFact::InstructionsAnswered, 0));
        $this->app->make(ScenarioPlayer::class)->playNext($run, fn () => '');
    }

    public function test_a_play_says_what_the_journal_holds_of_its_session(): void
    {
        $this->journal->idleAgent('Coder')->startSession('Coder', 'Coder');
        $unnamed = $this->runOf([]);
        $run = $this->runOf(['Coder' => $this->journal->agentCalled('Coder')->id]);
        $run->agentNamed('Coder');

        $this->assertSame(ScenarioRun::NO_NAMED_AGENT, $unnamed->sessionState());
        $this->assertStringEndsWith('active', explode(';', $run->sessionState())[0]);
    }

    /**
     * @param  array<string, string>  $agents
     */
    private function runOf(array $agents): ScenarioRun
    {
        $scenario = Scenario::read('claude-code/turn', '{"steps":[]}');

        return new ScenarioRun($scenario, $this->journal->ownerUser(), $agents, 'journal-runner@sha256:1');
    }
}
