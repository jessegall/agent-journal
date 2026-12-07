<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\ChangeAgentEffort\ChangeAgentEffortCommand;
use App\Agents\Exceptions\SessionSettingRefused;
use App\Drivers\Exceptions\TerminalDriverFixed;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner picks another effort for the session the agent runs now; an effort its driver lacks is refused.
 */
#[TestsCommand(ChangeAgentEffortCommand::class)]
final class ChangeAgentEffortTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Main');
    }

    public function test_the_running_session_runs_at_the_effort_from_now(): void
    {
        $session = $this->journal->sessionOf('Main');

        $this->journal->asOwner(new ChangeAgentEffortCommand($session->agent_id, $session->id, 'high'));

        $this->assertSame('high', $session->refresh()->effort);
    }

    public function test_an_effort_the_driver_lacks_is_refused(): void
    {
        $session = $this->journal->sessionOf('Main');

        $this->expectException(SessionSettingRefused::class);

        $this->journal->asOwner(new ChangeAgentEffortCommand($session->agent_id, $session->id, 'extreme'));
    }

    public function test_a_terminal_chat_keeps_the_effort_selected_in_its_terminal(): void
    {
        $session = $this->journal->idleAgent('Chat')->startSession('Chat', 'Chat', 'terminal-claude')->sessionOf('Chat');
        $this->expectException(TerminalDriverFixed::class);

        $this->journal->asOwner(new ChangeAgentEffortCommand($session->agent_id, $session->id, 'high'));
    }
}
