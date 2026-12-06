<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\OpenObservedTurn\OpenObservedTurnCommand;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\SessionTurnStatus;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A prompt typed in a terminal session opens its turn running, with its prompt handed in; a session already running a
 * turn opens no second one.
 */
#[TestsCommand(OpenObservedTurnCommand::class)]
final class OpenObservedTurnTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_typed_prompts_turn_runs_with_its_prompt_handed_in(): void
    {
        $session = $this->journal->owner()->idleAgent('Chat')->startSession('Chat', 'Chat', 'terminal-claude')->sessionOf('Chat');
        $request = TurnRequest::forSession($session, 'Fix the build.', []);

        $this->journal->asOwner(new OpenObservedTurnCommand($request));

        $turn = SessionTurnResolver::ofRequest($request->id)->optional()->resolve()->getOrElse(null);
        $this->assertSame(SessionTurnStatus::Running, $turn?->status);
        $this->assertNotNull($turn->prompt_accepted_at);
    }

    public function test_a_session_running_a_turn_opens_no_second_one(): void
    {
        $session = $this->journal->owner()->idleAgent('Chat')->startSession('Chat', 'Chat', 'terminal-claude')->sessionOf('Chat');
        $this->journal->asOwner(new OpenObservedTurnCommand(TurnRequest::forSession($session, 'Fix the build.', [])));
        $second = TurnRequest::forSession($session, 'And the tests.', []);

        $this->journal->asOwner(new OpenObservedTurnCommand($second));

        $this->assertNull(SessionTurnResolver::ofRequest($second->id)->optional()->resolve()->getOrElse(null));
    }
}
