<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\FailTurn\FailTurnCommand;
use App\Bus\Enums\CommandEntry;
use App\Sessions\Enums\TurnStatus;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The queue worker marks the turn of the agent's running session as failed when its container could not be started; an
 * agent with no running session has no turn to fail.
 */
#[TestsCommand(FailTurnCommand::class)]
final class FailTurnTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_running_sessions_turn_fails(): void
    {
        $agent = $this->journal->owner()->createAgent('Main');

        $this->journal->runAsJournal(CommandEntry::DriverWorker, 'turn failure', new FailTurnCommand($agent->id));

        $this->assertSame(TurnStatus::Failed, $this->journal->sessionOf('Main')->refresh()->turn_status);
    }

    public function test_an_agent_without_a_running_session_fails_nothing(): void
    {
        $this->journal->owner()->createAgent('Main');

        $this->journal->runAsJournal(CommandEntry::DriverWorker, 'turn failure', new FailTurnCommand('01jnoagent00000000000000000'));

        $this->assertSame(TurnStatus::Idle, $this->journal->sessionOf('Main')->refresh()->turn_status);
    }
}
