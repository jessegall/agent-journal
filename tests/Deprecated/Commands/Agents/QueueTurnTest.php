<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Agents\Commands\QueueTurn\QueueTurnCommand;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Models\TurnDispatch;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A claimed turn is queued: the journal runs it when its driver runs in containers, and holds it for a terminal
 * session's own terminal.
 */
#[TestsCommand(QueueTurnCommand::class)]
final class QueueTurnTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_journal_runs_a_container_sessions_turn(): void
    {
        $session = $this->journal->owner()->agent('Main')->sessionOf('Main');

        $request = TurnRequest::forSession($session, 'Go on.', []);

        $this->journal->asOwner(new QueueTurnCommand($request));

        $dispatch = TurnDispatch::query()->find($request->id);
        $this->assertSame([$request->prompt, true], [$dispatch?->request?->prompt, $dispatch?->due_at !== null]);
    }

    public function test_a_terminal_sessions_turn_is_held_for_its_terminal(): void
    {
        $session = $this->journal->owner()->idleAgent('Chat')->startSession('Chat', 'Chat', 'terminal-claude')
            ->sessionOf('Chat');

        $this->journal->asOwner(new QueueTurnCommand(TurnRequest::forSession($session, 'Go on.', [])));

        $this->assertSame(0, TurnDispatch::query()->count());
        $this->assertNotNull(AgentResolver::one($session->agent_id)->resolve()->liveSession);
    }
}
