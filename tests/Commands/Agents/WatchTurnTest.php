<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\WatchTurn\WatchTurnCommand;
use App\Bus\Enums\CommandEntry;
use App\Sessions\Enums\TurnStatus;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The queue worker looks at a session's turn once: a session that runs no turn needs no watching. The Docker suite
 * watches a turn's container to its exit.
 */
#[TestsCommand(WatchTurnCommand::class)]
final class WatchTurnTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_session_that_runs_no_turn_needs_no_watching(): void
    {
        $this->journal->owner()->createAgent('Main');
        $session = $this->journal->sessionOf('Main');

        $isRunning = $this->journal->runAsJournal(CommandEntry::DriverWorker, 'turn watch', new WatchTurnCommand($session->id));

        $this->assertFalse($isRunning);
        $this->assertSame(TurnStatus::Idle, $session->refresh()->turn_status);
    }
}
