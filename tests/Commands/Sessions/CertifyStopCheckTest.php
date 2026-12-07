<?php

declare(strict_types=1);

namespace Tests\Commands\Sessions;

use App\Records\Exceptions\RecordUnavailable;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\StopCheckResolver;
use App\Sessions\Commands\CertifyStopCheck\CertifyStopCheckCommand;
use App\Sessions\Dtos\StopIdentity;
use App\Sessions\Enums\StopCheckStatus;
use App\Sessions\Models\StopCheck;
use Carbon\CarbonImmutable;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A stop whose check passed has its work certified once: certifying it again keeps the first time, and a stop with
 * no check is not found.
 */
#[TestsCommand(CertifyStopCheckCommand::class)]
final class CertifyStopCheckTest extends TestCase
{
    use RefreshHookDatabase;

    private const string STOP = 'stop-1';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->idleAgent('Writer')->startSession('Writer', 'Writer');
    }

    public function test_a_passed_check_is_certified_once(): void
    {
        $this->passedCheck(self::STOP);
        $this->travelTo(CarbonImmutable::parse('2026-12-05 10:00:00'));
        $this->journal->asOwner($this->certifyCommand(self::STOP));
        $first = StopCheckResolver::forStop($this->stop(self::STOP))->one()->resolve()->certified_at;

        $this->travel(5)->minutes();
        $this->journal->asOwner($this->certifyCommand(self::STOP));

        $this->assertEquals($first, StopCheckResolver::forStop($this->stop(self::STOP))->one()->resolve()->certified_at);
        $this->assertEquals(CarbonImmutable::parse('2026-12-05 10:00:00'), $first);
    }

    public function test_a_stop_with_no_check_is_not_found(): void
    {
        $certifyUnknown = fn () => $this->journal->asOwner($this->certifyCommand('stop-never-opened'));

        $this->assertThrows($certifyUnknown, RecordUnavailable::class);
    }

    private function passedCheck(string $stopId): void
    {
        $session = $this->journal->sessionCalled('Writer');
        $policy = AgentSessionResolver::one($session->id)->resolve()->frozen_policy->get();
        StopCheck::create($this->stop($stopId), $policy);
        $check = StopCheckResolver::forStop($this->stop($stopId))->one()->resolve();
        $check->settle(StopCheckStatus::Passed, 'submission', '');
    }

    private function certifyCommand(string $stopId): CertifyStopCheckCommand
    {
        $session = $this->journal->sessionCalled('Writer');

        return new CertifyStopCheckCommand($session->agent_id, $session->id, $stopId);
    }

    private function stop(string $stopId): StopIdentity
    {
        $session = $this->journal->sessionCalled('Writer');

        return new StopIdentity($session->agent_id, $session->id, $stopId);
    }
}
