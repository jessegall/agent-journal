<?php

declare(strict_types=1);

namespace Tests\Commands\Sessions;

use App\Bus\Enums\CommandEntry;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\AnySessionStopCheckResolver;
use App\Sessions\Commands\CertifyPassedStops\CertifyPassedStopsCommand;
use App\Sessions\Dtos\StopIdentity;
use App\Sessions\Enums\StopCheckStatus;
use App\Sessions\Models\StopCheck;
use App\States\Engine\Engine\EngineAccess;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Engine\RunsEnginePasses;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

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
    private const array TABLES = ['agents', 'agent_sessions', 'session_tokens', 'agent_stacks', 'hook_calls', 'stop_checks'];

    private const string TRUSTED_ENTRY = 'stop certification sweep';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->idleAgent('Writer')->startSession('Writer', 'Writer');
    }

    public function test_only_the_passed_checks_are_certified(): void
    {
        $this->checkOf('stop-passed', StopCheckStatus::Passed);
        $this->checkOf('stop-failed', StopCheckStatus::Failed);
        $this->checkOf('stop-pending', StopCheckStatus::Pending);

        $this->pass($this->sweep(...));

        $this->assertTrue(AnySessionStopCheckResolver::of($this->stop('stop-passed'))->resolve()->get()->isCertified());
        $this->assertFalse(AnySessionStopCheckResolver::of($this->stop('stop-failed'))->resolve()->get()->isCertified());
        $this->assertFalse(AnySessionStopCheckResolver::of($this->stop('stop-pending'))->resolve()->get()->isCertified());
    }

    private function sweep(): void
    {
        $this->app->make(EngineAccess::class)->withinCleanup(
            CertifyPassedStopsCommand::CLEANUP_SCOPE,
            fn () => $this->journal->runAtTrustedEntry(
                CommandEntry::EngineCleanup,
                self::TRUSTED_ENTRY,
                new CertifyPassedStopsCommand(),
            ),
        );
    }

    private function checkOf(string $stopId, StopCheckStatus $status): void
    {
        $session = $this->journal->sessionCalled('Writer');
        $record = AgentSessionResolver::one($session->id)->resolve();
        StopCheck::create($record, $stopId, $record->frozen_policy->get());
        $check = AnySessionStopCheckResolver::of($this->stop($stopId))->resolve()->get();

        if ($status !== StopCheckStatus::Pending) {
            $check->settle($status, 'submission', '');
        }
    }

    private function stop(string $stopId): StopIdentity
    {
        $session = $this->journal->sessionCalled('Writer');

        return new StopIdentity($session->id, $stopId);
    }
}
