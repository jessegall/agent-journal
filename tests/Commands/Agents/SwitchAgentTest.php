<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\SwitchAgent\SwitchAgentCommand;
use App\Agents\Exceptions\StartRefused;
use App\Drivers\DriverKey;
use App\Drivers\Exceptions\TerminalDriverFixed;
use App\Drivers\Exceptions\TerminalStartRefused;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Commands\EndAgentSession\EndAgentSessionCommand;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner moves an agent to another driver, account or model: another model on the same account keeps the session,
 * another account ends it and starts a new one, a kept driver runs on the accounts of the driver it runs as, and an
 * account of another driver is refused.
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

        $this->assertSame(
            $session->id,
            AgentResolver::one($session->agent_id)->resolve()->liveSession?->id,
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
        $this->assertSame(
            $session->id,
            AgentResolver::one($session->agent_id)->resolve()->liveSession?->id,
        );

        $this->journal->asSystem(new EndAgentSessionCommand($session->id));

        $live = AgentResolver::one($session->agent_id)->resolve()->liveSession;
        $this->assertNotSame($session->id, $live?->id);
        $this->assertSame($home->id, $live?->account_id);
        $this->assertSame($session->effort, $live?->effort);
        $this->assertFalse($session->refresh()->isActive());
    }

    public function test_a_codex_account_moves_the_agent_onto_the_kept_codex_driver(): void
    {
        Queue::fake();
        $session = $this->journal->sessionOf('Main');
        $codex = $this->journal->createAccount('Codex', 'codex');
        $kept = DriverKey::fromString('kept-codex');

        $this->journal->asOwner(new SwitchAgentCommand($session->agent_id, $codex->id, $kept, 'gpt-6.2-sol'));
        $this->journal->asSystem(new EndAgentSessionCommand($session->id));

        $live = AgentResolver::one($session->agent_id)->resolve()->liveSession;
        $this->assertSame('kept-codex', $live?->driver_key->key);
        $this->assertSame($codex->id, $live?->account_id);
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
