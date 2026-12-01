<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Bus\Enums\CommandEntry;
use App\Sessions\Enums\TurnStatus;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The queue worker marks the agent's running session as starting a turn before its container is made; an agent with
 * no running session has no turn to start.
 */
#[TestsCommand(StartTurnCommand::class)]
final class StartTurnTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_running_session_starts_a_turn(): void
    {
        $agent = $this->journal->owner()->createAgent('Main');

        $this->journal->runAsJournal(CommandEntry::DriverWorker, 'turn start', new StartTurnCommand($agent->id));

        $this->assertSame(TurnStatus::Starting, $this->journal->sessionOf('Main')->refresh()->turn_status);
    }

    public function test_an_agent_without_a_running_session_starts_nothing(): void
    {
        $this->journal->owner()->createAgent('Main');

        $this->journal->runAsJournal(CommandEntry::DriverWorker, 'turn start', new StartTurnCommand('01jnoagent00000000000000000'));

        $this->assertSame(TurnStatus::Idle, $this->journal->sessionOf('Main')->refresh()->turn_status);
    }
}
