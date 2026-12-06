<?php

declare(strict_types=1);

namespace Domain\Problems\Tests\Unit;

use Carbon\CarbonImmutable;
use Domain\Problems\Data\ProblemObservation;
use Domain\Problems\Data\ProblemSubject;
use Domain\Problems\Enums\ProblemReason;
use Domain\Problems\Enums\ProblemSeverity;
use Domain\Problems\Enums\ProblemType;
use Domain\Problems\Tests\TestCase;

/**
 * A problem's fingerprint holds what the owner decided on: a diagnostic seen again keeps it, so an ignored warning
 * stays ignored, and a changed diagnostic gets a new one, so it shows again.
 */
final class ProblemObservationTest extends TestCase
{
    public function test_a_diagnostic_repeated_with_a_new_time_keeps_its_digest(): void
    {
        $first = $this->observation();
        $again = $this->observation(
            source: 'Host mac-1',
            since: '2026-11-28 15:40:00',
            title: 'mac-1.home still fails',
        );

        $this->assertSame($first->digest(), $again->digest());
    }

    public function test_a_changed_reason_gets_a_new_digest(): void
    {
        $first = $this->observation();
        $changed = $this->observation(reasonCode: ProblemReason::CallUnreachable, reason: 'TLS handshake timed out.');

        $this->assertNotSame($first->digest(), $changed->digest());
    }

    public function test_severity_advice_command_and_release_each_change_the_digest(): void
    {
        $first = $this->observation()->digest();

        $this->assertNotSame($first, $this->observation(severity: ProblemSeverity::Warning)->digest());
        $this->assertNotSame($first, $this->observation(advice: 'Enroll it again from Hosts.')->digest());
        $this->assertNotSame($first, $this->observation(command: 'docker compose logs host')->digest());
        $this->assertNotSame($first, $this->observation(targetRelease: '6.2.0')->digest());
    }

    public function test_another_subject_gets_another_digest(): void
    {
        $this->assertNotSame(
            $this->observation()->digest(),
            $this->observation(subject: new ProblemSubject(ProblemType::InstallationService, 'host-2'))->digest(),
        );
    }

    private function observation(
        ProblemSubject|null $subject = null,
        ProblemSeverity $severity = ProblemSeverity::Error,
        string $source = 'Host mac-1.home',
        string $since = '2026-11-28 15:13:00',
        string $title = 'The host mac-1.home has failed to reach the journal since 15:13',
        ProblemReason $reasonCode = ProblemReason::CallRefused,
        string $reason = 'Its last call was refused.',
        string $advice = 'Check that the machine is awake and online.',
        string|null $command = null,
        string|null $targetRelease = null,
    ): ProblemObservation {
        return new ProblemObservation(
            $subject ?? new ProblemSubject(ProblemType::InstallationService, 'host-1'),
            $severity,
            $source,
            CarbonImmutable::parse($since),
            $title,
            $reasonCode,
            $reason,
            $advice,
            $command,
            $targetRelease,
        );
    }
}
