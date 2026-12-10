<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Agents\Commands\SwitchAgent\SwitchAgentCommand;
use App\Agents\Exceptions\StartRefused;
use App\Drivers\DriverKey;
use App\Drivers\Exceptions\TerminalDriverFixed;
use App\Drivers\Exceptions\TerminalStartRefused;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Commands\EndAgentSession\EndAgentSessionCommand;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The owner moves an agent to another driver, account or model: another model on the same account keeps the session,
 * another account ends it and starts a new one, and an account of another driver is refused.
 */
#[TestsCommand(SwitchAgentCommand::class)]
final class SwitchAgentTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Main');
    }

    public function test_another_model_on_the_same_account_keeps_the_session(): void
    {
        $session = $this->journal->sessionOf('Main');

        $this->journal->asOwner(
            new SwitchAgentCommand($session->agent_id, driver: DriverKey::fromString('claude'), accountId: $session->account_id, model: 'opus'),
        );

        $actual = AgentResolver::one($session->agent_id)->resolve()->liveSession?->id;
        $this->assertSame(
            $session->id,
            $actual,
        );
        $this->assertSame('opus', $session->refresh()->model);
    }

    public function test_another_account_ends_the_session_and_starts_one_at_the_same_effort(): void
    {
        Queue::fake();
        $session = $this->journal->sessionOf('Main');
        $home = $this->journal->createAccount('Home');

        $this->journal->asOwner(
            new SwitchAgentCommand($session->agent_id, driver: DriverKey::fromString('claude'), accountId: $home->id, model: 'sonnet'),
        );

        $this->assertTrue($session->refresh()->isDeparting());
        $actual = AgentResolver::one($session->agent_id)->resolve()->liveSession?->id;
        $this->assertSame(
            $session->id,
            $actual,
        );

        $this->journal->asSystem(new EndAgentSessionCommand($session->id));

        $live = AgentResolver::one($session->agent_id)->resolve()->liveSession;
        $this->assertNotSame($session->id, $live?->id);
        $this->assertSame($home->id, $live?->account_id);
        $this->assertSame($session->effort, $live?->effort);
        $this->assertFalse($session->refresh()->isActive());
    }

    public function test_an_account_of_another_driver_is_refused(): void
    {
        $session = $this->journal->sessionOf('Main');
        $home = $this->journal->createAccount('Home', 'codex');

        $this->expectException(StartRefused::class);

        $this->journal->asOwner(
            new SwitchAgentCommand($session->agent_id, driver: DriverKey::fromString('claude'), accountId: $home->id, model: 'sonnet'),
        );
    }

    public function test_a_terminal_chat_is_not_switched_by_the_journal(): void
    {
        $session = $this->journal->idleAgent('Chat')->startSession(
            'Chat',
            'Chat',
            'terminal-claude',
        )->sessionOf('Chat');
        $account = $this->journal->createAccount('Home');
        $this->expectException(TerminalDriverFixed::class);

        $this->journal->asOwner(
            new SwitchAgentCommand($session->agent_id, driver: DriverKey::fromString('claude'), accountId: $account->id, model: 'sonnet'),
        );
    }

    public function test_no_agent_is_switched_onto_a_terminal_driver(): void
    {
        $session = $this->journal->sessionOf('Main');
        $this->expectException(TerminalStartRefused::class);

        $this->journal->asOwner(
            new SwitchAgentCommand($session->agent_id, driver: DriverKey::fromString('terminal-claude'), accountId: $session->account_id, model: 'opus'),
        );
    }
}
