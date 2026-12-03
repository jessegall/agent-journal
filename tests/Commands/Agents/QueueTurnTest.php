<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\QueueTurn\QueueTurnCommand;
use App\Agents\Jobs\RunSession;
use App\Agents\Models\AgentSession;
use App\Sessions\Data\TurnRequest;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A claimed turn is queued: the journal runs it when its driver runs in containers, and holds it for a terminal
 * session's own terminal.
 */
#[TestsCommand(QueueTurnCommand::class)]
final class QueueTurnTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake([RunSession::class]);
    }

    public function test_the_journal_runs_a_container_sessions_turn(): void
    {
        $session = $this->journal->owner()->agent('Main')->sessionOf('Main');

        $this->journal->asOwner(new QueueTurnCommand(TurnRequest::forSession($session, 'Go on.', [])));

        Bus::assertDispatched(RunSession::class);
    }

    public function test_a_terminal_sessions_turn_is_held_for_its_terminal(): void
    {
        $session = $this->journal->owner()->idleAgent('Chat')->startSession('Chat', 'Chat', 'terminal-claude')
            ->sessionOf('Chat');

        $this->journal->asOwner(new QueueTurnCommand(TurnRequest::forSession($session, 'Go on.', [])));

        Bus::assertNotDispatched(RunSession::class);
        $this->assertNotNull(AgentSession::findLiveOf($session->agent_id));
    }
}
