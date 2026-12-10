<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sessions;

use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Commands\CertifyStopVerification\CertifyStopVerificationCommand;
use App\Deprecated\Sessions\Enums\StopVerificationStatus;
use App\Deprecated\Sessions\Support\Exceptions\StopVerificationMissing;
use Carbon\CarbonImmutable;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A stop whose check passed has its work certified once: certifying it again keeps the first time, and a stop with
 * no check is not found.
 */
#[TestsCommand(CertifyStopVerificationCommand::class)]
final class CertifyStopVerificationTest extends TestCase
{
    use RefreshHookDatabase;

    private const string STOP = 'stop-1';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->idleAgent('Writer')->startSession('Writer', 'Writer');
    }

    public function test_a_passed_verification_is_certified_once(): void
    {
        $this->passedVerification(self::STOP);
        $this->travelTo(CarbonImmutable::parse('2026-12-05 10:00:00'));
        $this->journal->asOwner($this->certifyCommand(self::STOP));
        $first = $this->journal->sessionCalled('Writer')->stopVerificationOf(self::STOP)->get()->certified_at;

        $this->travel(5)->minutes();
        $this->journal->asOwner($this->certifyCommand(self::STOP));

        $this->assertEquals($first, $this->journal->sessionCalled('Writer')->stopVerificationOf(self::STOP)->get()->certified_at);
        $this->assertEquals(CarbonImmutable::parse('2026-12-05 10:00:00'), $first);
    }

    public function test_a_stop_with_no_verification_is_not_found(): void
    {
        $certifyUnknown = fn () => $this->journal->asOwner($this->certifyCommand('stop-never-opened'));

        $this->assertThrows($certifyUnknown, StopVerificationMissing::class);
    }

    private function passedVerification(string $stopId): void
    {
        $session = $this->journal->sessionCalled('Writer');
        $record = AgentSessionResolver::one($session->id)->resolve();
        $record->createStopVerification($stopId, $record->frozen_policy->get());
        $verification = $this->journal->sessionCalled('Writer')->stopVerificationOf($stopId)->get();
        $verification->settle(StopVerificationStatus::Passed, 'submission', '');
    }

    private function certifyCommand(string $stopId): CertifyStopVerificationCommand
    {
        $session = $this->journal->sessionCalled('Writer');

        return new CertifyStopVerificationCommand($session->id, $stopId);
    }
}
