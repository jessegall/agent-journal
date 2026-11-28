<?php

declare(strict_types=1);

namespace Tests\Machinery\Problems;

use App\Hosts\Commands\MarkSilentHosts\MarkSilentHostsCommand;
use App\Hosts\Commands\NotifyHostHeartbeat\NotifyHostHeartbeatCommand;
use App\Hosts\Commands\NotifyHostInventory\NotifyHostInventoryCommand;
use App\Hosts\Protocol\Payloads\HostInventoryPayload;
use App\Models\Problems\Problem;
use App\Problems\Enums\ProblemCheckType;
use App\Problems\Enums\ProblemReason;
use App\Problems\Enums\ProblemSeverity;
use App\Problems\Enums\ProblemType;
use App\Problems\ProblemScanContext;
use App\Problems\ProblemSources;
use App\Problems\Values\InstallationProblemSnapshot;
use App\Problems\Values\ProblemCheck;
use App\Problems\Values\ProblemSubject;
use App\Projects\Commands\RecordHostCallAnswered\RecordHostCallAnsweredCommand;
use App\Projects\Commands\RecordHostCallFailure\RecordHostCallFailureCommand;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The sources give each subject the problem the clock table prescribes: a genuine failure past a minute is a link
 * error, a contained host quiet for two minutes a warning, a host on another release a warning, an installation
 * service the updater gave up on an error; heartbeat silence is none, and missing evidence is unavailable, never
 * absent.
 */
#[TestsMachinery(ProblemSources::class)]
final class ProblemSourcesTest extends TestCase
{
    use RefreshHookDatabase;

    private const string ROUTE = '/host/instructions/claim';

    private CarbonImmutable $start;

    protected function setUp(): void
    {
        parent::setUp();

        $this->start = CarbonImmutable::parse('2026-11-28 15:00:00');
        $this->journal->travelTo($this->start)->useServerClockAt($this->start);
    }

    public function test_a_genuine_failure_is_a_link_error_only_strictly_past_its_minute(): void
    {
        $host = $this->journal->enrolledHost()->hostId;
        $this->journal->asSystem(new RecordHostCallFailureCommand($host, self::ROUTE, 500, 'boom'));
        $subject = new ProblemSubject(ProblemType::HostLink, $host);

        $atMinute = $this->scan(60);
        $pastMinute = $this->scan(61);
        $check = $this->check($subject, $pastMinute);

        $this->assertNotContains($host, $this->candidateIds(ProblemType::HostLink, $atMinute));
        $this->assertSame(ProblemCheckType::Unavailable, $this->check($subject, $atMinute)->type);
        $this->assertContains($host, $this->candidateIds(ProblemType::HostLink, $pastMinute));
        $this->assertSame(
            [ProblemSeverity::Error, ProblemReason::CallRefused, '15:00'],
            [
                $check->observation?->severity,
                $check->observation?->reasonCode,
                $check->observation?->since->format('H:i'),
            ],
        );
    }

    public function test_an_answer_on_another_route_keeps_the_link_error_and_one_on_its_route_clears_it(): void
    {
        $host = $this->journal->enrolledHost()->hostId;
        $this->journal->asSystem(new RecordHostCallFailureCommand($host, self::ROUTE, 0, 'refused'));
        $subject = new ProblemSubject(ProblemType::HostLink, $host);

        $this->journal->asSystem(new RecordHostCallAnsweredCommand($host, '/host/heartbeat', []));
        $kept = $this->check($subject, $this->scan(90));
        $this->journal->asSystem(new RecordHostCallAnsweredCommand($host, self::ROUTE.'?limit=10', []));
        $cleared = $this->check($subject, $this->scan(95));

        $this->assertSame(ProblemReason::CallUnreachable, $kept->observation?->reasonCode);
        $this->assertSame(ProblemCheckType::Absent, $cleared->type);
    }

    public function test_heartbeat_silence_alone_is_no_problem(): void
    {
        $host = $this->journal->enrolledHost()->hostId;
        $this->journal->asSystem(new NotifyHostHeartbeatCommand($host, [], null));
        $this->journal->travelTo($this->start->addMinutes(5))->useServerClockAt($this->start->addMinutes(5));
        $this->journal->asSystem(new MarkSilentHostsCommand());

        $scan = $this->scan(600);

        $this->assertNotContains($host, $this->candidateIds(ProblemType::HostLink, $scan));
        $this->assertSame(
            ProblemCheckType::Absent,
            $this->check(new ProblemSubject(ProblemType::HostLink, $host), $scan)->type,
        );
    }

    public function test_a_contained_host_quiet_past_two_minutes_is_a_warning_until_a_failure_matures(): void
    {
        $this->journal->enrollContainedHost('Box', [base_path()]);
        $host = $this->journal->hostCalled('Box')->hostId;
        $this->journal->asSystem(new RecordHostCallAnsweredCommand($host, '/host/heartbeat', []));
        $quiet = new ProblemSubject(ProblemType::HostQuiet, $host);

        $this->assertSame(ProblemCheckType::Absent, $this->check($quiet, $this->scan(120))->type);
        $warning = $this->check($quiet, $this->scan(121));

        $this->journal->travelTo($this->start->addSeconds(150));
        $this->journal->asSystem(new RecordHostCallFailureCommand($host, self::ROUTE, 500, 'boom'));
        $freshFailure = $this->check($quiet, $this->scan(180));
        $matured = $this->check($quiet, $this->scan(211));

        $this->assertSame(
            [ProblemSeverity::Warning, ProblemReason::ContainedQuiet, 'docker compose logs agent-host --tail 50'],
            [$warning->observation?->severity, $warning->observation?->reasonCode, $warning->observation?->command],
        );
        $this->assertContains($host, $this->candidateIds(ProblemType::HostQuiet, $this->scan(121)));
        $this->assertSame(ProblemCheckType::Present, $freshFailure->type);
        $this->assertSame(ProblemCheckType::Absent, $matured->type);
    }

    public function test_a_host_on_another_release_is_a_warning_and_no_publication_is_unavailable(): void
    {
        $host = $this->journal->enrolledHost()->hostId;
        $this->journal->asSystem(new NotifyHostInventoryCommand($host, HostInventoryPayload::from([
            'protocol' => 1,
            'release' => '6.1.4',
            'capabilities' => [],
            'processes' => [],
        ])));
        $subject = new ProblemSubject(ProblemType::HostRelease, $host);

        $published = $this->check($subject, $this->scan(1, '6.2.0'));
        $unpublished = $this->scan(1, null);

        $this->assertSame(
            [ProblemSeverity::Warning, ProblemReason::ReleaseMismatch, '6.2.0', null],
            [
                $published->observation?->severity,
                $published->observation?->reasonCode,
                $published->observation?->targetRelease,
                $published->observation?->command,
            ],
        );
        $this->assertStringContainsString('6.1.4', (string) $published->observation?->reason);
        $this->assertContains($host, $this->candidateIds(ProblemType::HostRelease, $this->scan(1, '6.2.0')));
        $this->assertSame([], $this->candidateIds(ProblemType::HostRelease, $unpublished));
        $this->assertSame(ProblemCheckType::Unavailable, $this->check($subject, $unpublished)->type);
        $this->assertSame(ProblemCheckType::Absent, $this->check($subject, $this->scan(1, '6.1.4'))->type);
    }

    public function test_a_subject_with_an_active_occurrence_is_no_candidate(): void
    {
        $host = $this->journal->enrolledHost()->hostId;
        $this->journal->asSystem(new RecordHostCallFailureCommand($host, self::ROUTE, 500, 'boom'));
        $scan = $this->scan(61);
        $observation = $this->check(new ProblemSubject(ProblemType::HostLink, $host), $scan)->observation;
        $this->assertNotNull($observation);

        Problem::create($observation);

        $this->assertNotContains($host, $this->candidateIds(ProblemType::HostLink, $scan));
    }

    public function test_a_removed_host_is_absent(): void
    {
        $gone = new ProblemSubject(ProblemType::HostLink, '01JHOSTGONE000000000000000');
        $check = $this->check($gone, $this->scan(1));

        $this->assertSame([ProblemCheckType::Absent, 'The host was removed.'], [$check->type, $check->explanation]);
    }

    public function test_a_service_the_updater_gave_up_on_is_an_error_with_its_log_command(): void
    {
        $scan = $this->scan(1, null, $this->snapshot([
            $this->failing('scheduler', attempts: 3, isExhausted: true),
            $this->failing('queue', attempts: 1, isExhausted: false),
            ['name' => 'web', 'type' => 'service', 'state' => 'healthy'],
        ]));
        $scheduler = $this->check(new ProblemSubject(ProblemType::InstallationService, 'scheduler'), $scan);

        $this->assertSame(['scheduler'], $this->candidateIds(ProblemType::InstallationService, $scan));
        $this->assertSame(
            [ProblemSeverity::Error, ProblemReason::Stopped, 'docker compose logs scheduler --tail 50', '14:40'],
            [
                $scheduler->observation?->severity,
                $scheduler->observation?->reasonCode,
                $scheduler->observation?->command,
                $scheduler->observation?->since->format('H:i'),
            ],
        );
        $this->assertSame(ProblemCheckType::Unavailable, $this->installationCheck('queue', $scan)->type);
        $this->assertSame(ProblemCheckType::Absent, $this->installationCheck('web', $scan)->type);
        $this->assertSame(ProblemCheckType::Absent, $this->installationCheck('reverb', $scan)->type);
    }

    public function test_an_unavailable_snapshot_never_reads_as_absent(): void
    {
        $scan = $this->scan(1, null, InstallationProblemSnapshot::unavailable());

        $this->assertSame([], $this->candidateIds(ProblemType::InstallationService, $scan));
        $this->assertSame(ProblemCheckType::Unavailable, $this->installationCheck('scheduler', $scan)->type);
    }

    private function installationCheck(string $name, ProblemScanContext $scan): ProblemCheck
    {
        return $this->check(new ProblemSubject(ProblemType::InstallationService, $name), $scan);
    }

    private function check(ProblemSubject $subject, ProblemScanContext $scan): ProblemCheck
    {
        return DB::transaction(fn () => $this->app->make(ProblemSources::class)->lockSubject($subject, $scan)->check);
    }

    /**
     * @return list<string>
     */
    private function candidateIds(ProblemType $type, ProblemScanContext $scan): array
    {
        $subjects = [...$this->app->make(ProblemSources::class)->candidates($scan)];

        return array_values(array_map(
            fn (ProblemSubject $subject) => $subject->id,
            array_filter($subjects, fn (ProblemSubject $subject) => $subject->type === $type),
        ));
    }

    private function scan(
        int $secondsLater,
        string|null $release = null,
        InstallationProblemSnapshot|null $installation = null,
    ): ProblemScanContext {
        return ProblemScanContext::at(
            $this->start->addSeconds($secondsLater),
            $release,
            $installation ?? InstallationProblemSnapshot::unavailable(),
        );
    }

    /**
     * @param  list<array<string, mixed>>  $services
     */
    private function snapshot(array $services): InstallationProblemSnapshot
    {
        $bytes = json_encode(['version' => 1, 'observedAt' => '2026-11-28T15:00:00Z', 'services' => $services]);

        return InstallationProblemSnapshot::decode((string) $bytes, $this->start->addSecond());
    }

    /**
     * @return array<string, mixed>
     */
    private function failing(string $name, int $attempts, bool $isExhausted): array
    {
        return [
            'name' => $name, 'type' => 'service', 'state' => 'failing', 'code' => 'stopped',
            'since' => '2026-11-28T14:40:00Z', 'attempts' => $attempts, 'exhausted' => $isExhausted,
            'detail' => ['exitStatus' => 1],
        ];
    }
}
