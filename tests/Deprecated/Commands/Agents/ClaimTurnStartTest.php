<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Agents\Commands\ClaimTurnStart\ClaimTurnStartCommand;
use App\Agents\Commands\FailTurn\FailTurnCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Agents\TurnStartService;
use App\Drivers\Exceptions\TerminalStartRefused;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Data\TurnFailure;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Enums\TurnFailureCategory;
use App\Sessions\Support\StartProfileKey;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The queue worker runs an admitted turn; a session started from a profile revision that was retired takes no new
 * turn, and a turn past its reservation starts nothing.
 */
#[TestsCommand(ClaimTurnStartCommand::class)]
final class ClaimTurnStartTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_session_of_a_retired_revision_is_stopped_and_takes_no_turn(): void
    {
        $agent = $this->journal->owner()->installProfiles()->createAgent('Main');
        $request = $this->admitted($agent->id);
        $this->journal->retireProfile(StartProfileKey::fromString('agent'));

        $claimed = $this->journal->asSystem(new ClaimTurnStartCommand($request->sessionId, $request->id),
            'turn start',
        )->get();
        $this->assertFalse($claimed);
        $actual = AgentSessionResolver::one($request->sessionId)->resolve()->turns()->find($request->id)?->status;
        $this->assertNotSame(
            SessionTurnStatus::Running,
            $actual,
        );
    }

    public function test_the_journal_claims_a_reserved_turn_under_its_entry_and_keeps_the_accounts_login_folder(): void
    {
        $request = $this->admitted($this->journal->owner()->createAgent('Main')->id);

        $claim = new ClaimTurnStartCommand($request->sessionId, $request->id);
        $claimed = $this->journal->asSystem($claim,
            TurnStartService::CLAIM_ENTRY,
        );
        $this->assertTrue($claimed->get());

        $turn = AgentSessionResolver::one(
            $request->sessionId,
        )->resolve()->turns()->find($request->id) ?? $this->fail('No turn.');
        $this->assertNotNull($turn->launch_claimed_at);
        $this->assertNotSame('', (string) $turn->credential_folder);
    }

    public function test_a_turn_past_its_reservation_starts_nothing(): void
    {
        $request = $this->admitted($this->journal->owner()->createAgent('Main')->id);
        $failure = TurnFailure::of(TurnFailureCategory::StartRefused, 'no container');
        $this->journal->asSystem(new FailTurnCommand($request->sessionId, $request->id, $failure),
            'turn failure',
        );

        $condition = $this->journal->asSystem(new ClaimTurnStartCommand($request->sessionId, $request->id),
            'turn start',
        )->get();
        $this->assertFalse($condition);

        $actual = AgentSessionResolver::one($request->sessionId)->resolve()->turns()->find($request->id)?->status;
        $this->assertSame(
            SessionTurnStatus::Failed,
            $actual,
        );
    }

    public function test_the_journal_runs_no_turn_of_a_terminal_chat(): void
    {
        $session = $this->journal->owner()->installProfiles()->idleAgent('Chat')
            ->startSession('Chat', 'Chat', 'terminal-claude')->sessionOf('Chat');
        $request = $this->admitted($session->agent_id);
        $this->expectException(TerminalStartRefused::class);

        $this->journal->asSystem(new ClaimTurnStartCommand($request->sessionId, $request->id),
            'turn start',
        );
    }

    private function admitted(string $agentId): TurnRequest
    {
        $session = AgentResolver::one($agentId)->resolve()->liveSession ?? $this->fail('No session.');
        $request = TurnRequest::forSession($session, 'Go on.', []);
        $this->journal->asSystem(new StartTurnCommand($request), 'turn start');

        return $request;
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
