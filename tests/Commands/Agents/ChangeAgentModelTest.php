<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\ChangeAgentModel\ChangeAgentModelCommand;
use App\Agents\Exceptions\SessionSettingRefused;
use App\Drivers\Exceptions\TerminalDriverFixed;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner picks another model for the session the agent runs now; a model its driver lacks and a session that is no
 * longer the agent's running one are refused.
 */
#[TestsCommand(ChangeAgentModelCommand::class)]
final class ChangeAgentModelTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Main');
    }

    public function test_the_running_session_runs_on_the_model_from_now(): void
    {
        $session = $this->journal->sessionOf('Main');

        $this->journal->asOwner(new ChangeAgentModelCommand($session->agent_id, $session->id, 'opus'));

        $this->assertSame('opus', $session->refresh()->model);
    }

    public function test_a_model_the_driver_lacks_is_refused(): void
    {
        $session = $this->journal->sessionOf('Main');

        $this->expectException(SessionSettingRefused::class);

        $this->journal->asOwner(new ChangeAgentModelCommand($session->agent_id, $session->id, 'gpt-6-luna'));
    }

    public function test_a_session_that_no_longer_runs_is_refused(): void
    {
        $session = $this->journal->sessionOf('Main');

        $this->expectException(SessionSettingRefused::class);

        $this->journal->asOwner(new ChangeAgentModelCommand($session->agent_id, Str::lower((string) Str::ulid()), 'opus'));
    }

    public function test_a_terminal_chat_keeps_the_model_selected_in_its_terminal(): void
    {
        $session = $this->journal->idleAgent('Chat')->startSession('Chat', 'Chat', 'terminal-claude')->sessionOf('Chat');
        $this->expectException(TerminalDriverFixed::class);

        $this->journal->asOwner(new ChangeAgentModelCommand($session->agent_id, $session->id, 'opus'));
    }
}
