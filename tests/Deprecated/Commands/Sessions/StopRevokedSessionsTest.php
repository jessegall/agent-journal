<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sessions;

use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Commands\StopRevokedSessions\StopRevokedSessionsCommand;
use App\Deprecated\Sessions\Enums\SessionStatus;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * Sessions started from a retired profile revision stop, and a revision that was never retired stops none.
 */
#[TestsCommand(StopRevokedSessionsCommand::class)]
final class StopRevokedSessionsTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    public function test_a_session_of_a_retired_revision_stops(): void
    {
        $this->journal->owner()->installProfiles()->agent('Writer');
        $session = $this->journal->sessionOf('Writer');
        $revision = (int) $session->profile_revision;

        $actual = $this->journal->asSystem(new StopRevokedSessionsCommand(
            StartProfileKey::fromString('agent'),
            $revision,
        ),
            'retired profile revision',
        )->get();
        $this->assertSame(0, $actual);

        $this->journal->retireProfile(StartProfileKey::fromString('agent'));

        $this->assertSame(SessionStatus::Ended, AgentSessionResolver::one($session->id)->resolve()->status);
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
