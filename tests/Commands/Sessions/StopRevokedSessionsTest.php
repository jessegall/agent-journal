<?php

declare(strict_types=1);

namespace Tests\Commands\Sessions;

use App\Bus\Enums\CommandEntry;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Commands\StopRevokedSessions\StopRevokedSessionsCommand;
use App\Sessions\Enums\SessionStatus;
use App\Sessions\Support\StartProfileKey;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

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

        $this->assertSame(0, $this->journal->runAtTrustedEntry(
            CommandEntry::DriverWorker,
            'retired profile revision',
            new StopRevokedSessionsCommand(StartProfileKey::fromString('agent'), $revision),
        )->get());

        $this->journal->retireProfile(StartProfileKey::fromString('agent'));

        $this->assertSame(SessionStatus::Ended, AgentSessionResolver::one($session->id)->resolve()->status);
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
