<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\CloseTerminalTurn\CloseTerminalTurnCommand;
use App\Agents\Commands\OpenObservedTurn\OpenObservedTurnCommand;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\SessionTurnStatus;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A terminal turn closes cleanly at a stop every state let through; a turn of another session is left alone.
 */
#[TestsCommand(CloseTerminalTurnCommand::class)]
final class CloseTerminalTurnTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_terminal_turn_ends_cleanly(): void
    {
        $session = $this->journal->owner()->idleAgent('Chat')->startSession('Chat', 'Chat', 'terminal-claude')->sessionOf('Chat');
        $request = TurnRequest::forSession($session, 'Fix the build.', []);
        $this->journal->asOwner(new OpenObservedTurnCommand($request));

        $this->journal->asOwner(new CloseTerminalTurnCommand($session->agent_id, $session->id, $request->id));

        $this->assertSame(SessionTurnStatus::Exited, SessionTurnResolver::ofRequest($request->id)->optional()->resolve()->getOrElse(null)?->status);
    }

    public function test_a_turn_of_another_session_is_left_alone(): void
    {
        $session = $this->journal->owner()->idleAgent('Chat')->startSession('Chat', 'Chat', 'terminal-claude')->sessionOf('Chat');
        $other = $this->journal->idleAgent('Other')->startSession('Other', 'Other', 'terminal-claude')->sessionOf('Other');
        $request = TurnRequest::forSession($session, 'Fix the build.', []);
        $this->journal->asOwner(new OpenObservedTurnCommand($request));

        $this->journal->asOwner(new CloseTerminalTurnCommand($other->agent_id, $other->id, $request->id));

        $this->assertSame(SessionTurnStatus::Running, SessionTurnResolver::ofRequest($request->id)->optional()->resolve()->getOrElse(null)?->status);
    }
}
