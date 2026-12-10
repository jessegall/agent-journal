<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Installation;

use App\Deprecated\Installation\Dtos\InstallationProblemSnapshot;
use App\Deprecated\Installation\Enums\InstallationFaultCode;
use App\Deprecated\Installation\Enums\InstallationServiceType;
use App\Deprecated\Installation\Exceptions\InvalidInstallationSnapshot;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Deprecated\TestCase;

/**
 * The updater's snapshot is trusted whole or not at all: a valid version-1 file gives every configured service, an
 * empty complete one gives none, and any malformed, oversize, stale or early file is refused, so the journal keeps
 * what it recorded (story 'The updater snapshot is unavailable').
 */
final class InstallationProblemSnapshotTest extends TestCase
{
    private const string NOW = '2026-11-28T15:30:00Z';

    public function test_a_valid_snapshot_gives_each_service_and_the_ones_given_up(): void
    {
        $snapshot = InstallationProblemSnapshot::decode($this->snapshot(), $this->now());

        $this->assertTrue($snapshot->isAvailable);
        $this->assertSame(['web', 'scheduler'], array_map(fn ($service) => $service->name, $snapshot->services()));
        $givenUp = $snapshot->givenUp()[0];
        $failure = $givenUp->failure;
        $this->assertSame(
            ['scheduler', InstallationServiceType::Service, InstallationFaultCode::Stopped, 3, 1, '14:40'],
            [
                $givenUp->name, $givenUp->type, $failure?->code, $failure?->attempts, $failure?->exitStatus,
                $failure?->since()->format('H:i'),
            ],
        );
        $this->assertTrue($snapshot->configures('web'));
        $this->assertFalse($snapshot->configures('queue'));
    }

    public function test_an_empty_complete_snapshot_is_valid_and_configures_nothing(): void
    {
        $snapshot = InstallationProblemSnapshot::decode($this->snapshot(services: []), $this->now());

        $this->assertTrue($snapshot->isAvailable);
        $this->assertSame([], $snapshot->services());
    }

    public function test_an_unavailable_snapshot_replies_nothing(): void
    {
        $snapshot = InstallationProblemSnapshot::unavailable();

        $this->assertFalse($snapshot->isAvailable);
        $this->assertSame([], $snapshot->givenUp());
    }

    #[DataProvider('refusals')]
    public function test_a_snapshot_that_cannot_be_trusted_is_refused_whole(string $bytes): void
    {
        $this->expectException(InvalidInstallationSnapshot::class);

        InstallationProblemSnapshot::decode($bytes, $this->now());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function refusals(): array
    {
        $healthy = ['name' => 'web', 'type' => 'service', 'state' => 'healthy'];
        $failing = [
            'name' => 'scheduler', 'type' => 'service', 'state' => 'failing', 'code' => 'stopped',
            'since' => '2026-11-28T14:40:00Z', 'attempts' => 3, 'exhausted' => true, 'detail' => ['exitStatus' => 1],
        ];

        return [
            'not JSON' => ['{"version": 1,'],
            'a version it does not know' => [self::snapshot(version: 2)],
            'a malformed row' => [self::snapshot(services: [['name' => 'web', 'state' => 'healthy']])],
            'a name twice' => [self::snapshot(services: [$healthy, $healthy])],
            'an unknown code' => [self::snapshot(services: [['code' => 'exploded'] + $failing])],
            'an unknown state' => [self::snapshot(services: [['state' => 'sleeping'] + $healthy])],
            'an unsafe name' => [self::snapshot(services: [['name' => '../web'] + $healthy])],
            'a time that is not UTC' => [self::snapshot(observedAt: '2026-11-28T16:30:00+01:00')],
            'a time that does not exist' => [
                self::snapshot(services: [['since' => '2026-02-31T10:00:00Z'] + $failing]),
            ],
            'a stale snapshot' => [self::snapshot(observedAt: '2026-11-28T15:14:59Z')],
            'an observation ahead of the clock' => [self::snapshot(observedAt: '2026-11-28T15:30:31Z')],
            'an oversize file' => [str_pad(self::snapshot(), InstallationProblemSnapshot::BYTE_LIMIT + 1)],
            'a negative try count' => [self::snapshot(services: [['attempts' => -1] + $failing])],
            'an exit status that is no number' => [
                self::snapshot(services: [['detail' => ['exitStatus' => '1']] + $failing]),
            ],
        ];
    }

    /**
     * @param  list<array<string, mixed>>|null  $services
     */
    private static function snapshot(
        int $version = 1,
        string $observedAt = '2026-11-28T15:29:00Z',
        array|null $services = null,
    ): string {
        return json_encode([
            'version' => $version,
            'observedAt' => $observedAt,
            'services' => $services ?? [
                ['name' => 'web', 'type' => 'service', 'state' => 'healthy'],
                [
                    'name' => 'scheduler', 'type' => 'service', 'state' => 'failing', 'code' => 'stopped',
                    'since' => '2026-11-28T14:40:00Z', 'attempts' => 3, 'exhausted' => true,
                    'detail' => ['exitStatus' => 1],
                ],
            ],
        ], JSON_THROW_ON_ERROR);
    }

    private function now(): CarbonImmutable
    {
        return CarbonImmutable::parse(self::NOW);
    }
}
