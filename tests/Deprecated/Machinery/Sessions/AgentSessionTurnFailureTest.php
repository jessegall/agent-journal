<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Sessions;

use App\Agents\Models\AgentSession;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Enums\TurnStatus;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A failed turn keeps the driver's reason on its session, so the start screen can say why, and the next clean turn
 * clears it.
 */
#[TestsMachinery(AgentSession::class)]
final class AgentSessionTurnFailureTest extends TestCase
{
    use RefreshHookDatabase;

    private const string REASON = 'Failed to authenticate: OAuth token revoked.';

    public function test_a_failed_turn_keeps_its_reason_until_a_clean_turn(): void
    {
        $this->journal->owner()->agent('Writer');
        $session = $this->journal->sessionOf('Writer');

        AgentSessionResolver::one($session->id)->resolve()->failTurn(self::REASON);

        $this->assertSame([TurnStatus::Failed, self::REASON], [$session->refresh()->turn_status, $session->turn_failure]);

        AgentSessionResolver::one($session->id)->resolve()->endTurn(true);

        $this->assertNull($session->refresh()->turn_failure);
    }
}
