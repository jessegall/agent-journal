<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\ChangeAgentRunSettings\ChangeAgentRunSettingsCommand;
use App\Agents\Exceptions\SessionSettingRefused;
use App\Drivers\Exceptions\TerminalDriverFixed;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner picks another model, effort or both for the session the agent runs now; a value its driver lacks, a
 * session that is no longer the agent's running one and a session whose terminal chooses its settings are refused.
 */
#[TestsCommand(ChangeAgentRunSettingsCommand::class)]
final class ChangeAgentRunSettingsTest extends TestCase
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

        $this->journal->asOwner(new ChangeAgentRunSettingsCommand($session->agent_id, $session->id, 'opus', null));

        $this->assertSame('opus', $session->refresh()->model);
    }

    public function test_the_running_session_runs_at_the_effort_from_now(): void
    {
        $session = $this->journal->sessionOf('Main');

        $this->journal->asOwner(new ChangeAgentRunSettingsCommand($session->agent_id, $session->id, null, 'high'));

        $this->assertSame('high', $session->refresh()->effort);
    }

    public function test_a_model_and_an_effort_change_together(): void
    {
        $session = $this->journal->sessionOf('Main');

        $this->journal->asOwner(new ChangeAgentRunSettingsCommand($session->agent_id, $session->id, 'opus', 'high'));

        $session->refresh();
        $this->assertSame(['opus', 'high'], [$session->model, $session->effort]);
    }

    public function test_an_effort_the_driver_lacks_is_refused(): void
    {
        $session = $this->journal->sessionOf('Main');

        $this->expectException(SessionSettingRefused::class);

        $this->journal->asOwner(new ChangeAgentRunSettingsCommand($session->agent_id, $session->id, null, 'extreme'));
    }

    public function test_a_model_the_driver_lacks_is_refused(): void
    {
        $session = $this->journal->sessionOf('Main');

        $this->expectException(SessionSettingRefused::class);

        $this->journal->asOwner(
            new ChangeAgentRunSettingsCommand($session->agent_id, $session->id, 'gpt-6-luna', null),
        );
    }

    public function test_a_session_that_no_longer_runs_is_refused(): void
    {
        $session = $this->journal->sessionOf('Main');

        $this->expectException(SessionSettingRefused::class);

        $this->journal->asOwner(
            new ChangeAgentRunSettingsCommand($session->agent_id, Str::lower((string) Str::ulid()), 'opus', null),
        );
    }

    public function test_a_terminal_chat_keeps_the_settings_selected_in_its_terminal(): void
    {
        $session = $this->journal->idleAgent('Chat')->startSession(
            'Chat',
            'Chat',
            'terminal-claude',
        )->sessionOf('Chat');
        $this->expectException(TerminalDriverFixed::class);

        $this->journal->asOwner(new ChangeAgentRunSettingsCommand($session->agent_id, $session->id, 'opus', null));
    }
}
