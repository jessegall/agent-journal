<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sessions;

use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Commands\CertifyPassedStops\CertifyPassedStopsCommand;
use App\Deprecated\Sessions\Enums\StopVerificationStatus;
use App\Deprecated\States\Engine\Engine\EngineAccess;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Engine\RunsEnginePasses;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * The engine's sweep certifies the stops whose checks passed after their stop was answered, and leaves a failed or
 * still pending check uncertified.
 */
#[TestsCommand(CertifyPassedStopsCommand::class)]
final class CertifyPassedStopsTest extends TestCase
{
    use CommitsHookRecords;
    use RunsEnginePasses;

    /**
     * An engine pass reads on a fresh scope, so the rows it certifies are committed and emptied around each test.
     */
    private const array TABLES = [
        'agents',
        'agent_sessions',
        'session_tokens',
        'agent_stacks',
        'hook_calls',
        'stop_verifications',
    ];

    private const string TRUSTED_ENTRY = 'stop certification sweep';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->idleAgent('Writer')->startSession('Writer', 'Writer');
    }

    public function test_only_the_passed_verifications_are_certified(): void
    {
        $this->verificationOf('stop-passed', StopVerificationStatus::Passed);
        $this->verificationOf('stop-failed', StopVerificationStatus::Failed);
        $this->verificationOf('stop-pending', StopVerificationStatus::Pending);

        $this->pass($this->sweep(...));

        $this->assertTrue(
            $this->journal->sessionCalled('Writer')->stopVerificationOf('stop-passed')->get()->isCertified(),
        );
        $this->assertFalse(
            $this->journal->sessionCalled('Writer')->stopVerificationOf('stop-failed')->get()->isCertified(),
        );
        $this->assertFalse(
            $this->journal->sessionCalled('Writer')->stopVerificationOf('stop-pending')->get()->isCertified(),
        );
    }

    private function sweep(): void
    {
        $this->app->make(EngineAccess::class)->withinCleanup(
            CertifyPassedStopsCommand::CLEANUP_SCOPE,
            fn () => $this->journal->asSystem(new CertifyPassedStopsCommand(),
                self::TRUSTED_ENTRY,
            ),
        );
    }

    private function verificationOf(string $stopId, StopVerificationStatus $status): void
    {
        $session = $this->journal->sessionCalled('Writer');
        $record = AgentSessionResolver::one($session->id)->resolve();
        $record->createStopVerification($stopId, $record->frozen_policy->get());
        $verification = $this->journal->sessionCalled('Writer')->stopVerificationOf($stopId)->get();

        if ($status !== StopVerificationStatus::Pending) {
            $verification->settle($status, 'submission', '');
        }
    }
}
