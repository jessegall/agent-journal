<?php

declare(strict_types=1);

namespace Tests\Machinery\Problems;

use App\Files\Contracts\Files;
use App\Files\Enums\Permissions;
use App\Files\Enums\Place;
use App\Models\Problems\Problem;
use App\Models\Problems\ProblemChange;
use App\Problems\Enums\ProblemStatus;
use App\Problems\ProblemScan;
use App\Projects\Commands\RecordHostCallAnswered\RecordHostCallAnsweredCommand;
use App\Projects\Commands\RecordHostCallFailure\RecordHostCallFailureCommand;
use App\Values\FilePath;
use App\Web\InstallationFaults;
use Carbon\CarbonImmutable;
use Psr\Log\LoggerInterface;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * One scan opens one occurrence per fault, an identical scan writes nothing, and a host that answers on its failing
 * route is cleared within the next scan (story 'A healthy host calls again').
 */
#[TestsMachinery(ProblemScan::class)]
final class ProblemScanTest extends TestCase
{
    use RefreshHookDatabase;

    private const string ROUTE = '/host/instructions/claim';

    private CarbonImmutable $start;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
        $this->start = CarbonImmutable::parse('2026-11-28 15:00:00');
        $this->journal->travelTo($this->start)->useServerClockAt($this->start);
        $this->snapshotIs([[
            'name' => 'scheduler', 'type' => 'service', 'state' => 'failing', 'code' => 'stopped',
            'since' => '2026-11-28T14:40:00Z', 'attempts' => 5, 'exhausted' => true, 'detail' => ['exitStatus' => 1],
        ]]);
    }

    public function test_one_scan_opens_one_occurrence_per_fault_and_an_identical_scan_writes_nothing(): void
    {
        $host = $this->journal->enrolledHost()->hostId;
        $this->journal->asSystem(new RecordHostCallFailureCommand($host, self::ROUTE, 500, 'boom'));
        $this->journal->travelTo($this->start->addMinutes(2));

        $this->scan();
        $opened = Problem::query()->active()->pluck('active_key')->sort()->values()->all();
        $changes = ProblemChange::resolveLatestSequence();
        $this->scan();

        $this->assertSame(["host-link:{$host}", 'installation-service:scheduler'], $opened);
        $this->assertSame(2, Problem::query()->active()->count());
        $this->assertSame($changes, ProblemChange::resolveLatestSequence());
    }

    public function test_a_host_that_answers_on_its_failing_route_is_cleared_within_one_scan(): void
    {
        $host = $this->journal->enrolledHost()->hostId;
        $this->journal->asSystem(new RecordHostCallFailureCommand($host, self::ROUTE, 500, 'boom'));
        $this->journal->travelTo($this->start->addMinutes(2));
        $this->scan();

        $this->journal->asSystem(new RecordHostCallAnsweredCommand($host, self::ROUTE, []));
        $this->scan();

        $link = Problem::query()->closedAs(ProblemStatus::Cleared)->firstOrFail();
        $this->assertSame("host-link:{$host}", $link->observation->subject->key());
        $this->assertSame(['installation-service:scheduler'], Problem::query()->active()->pluck('active_key')->all());
    }

    private function scan(): void
    {
        $this->app->make(ProblemScan::class)->scan();
    }

    /**
     * @param  list<array<string, mixed>>  $services
     */
    private function snapshotIs(array $services): void
    {
        $faults = FilePath::in(Place::Temporary, 'problem-scan-test/faults.json');
        $files = $this->app->make(Files::class);

        if (! $files->isFolder($faults->parent())) {
            $files->makeFolder($faults->parent(), Permissions::Shared);
        }

        $files->write($faults, json_encode([
            'version' => 1,
            'observedAt' => '2026-11-28T15:00:00Z',
            'services' => $services,
        ], JSON_THROW_ON_ERROR));
        $this->app->instance(
            InstallationFaults::class,
            new InstallationFaults($files, $faults, $this->app->make(LoggerInterface::class)),
        );
    }
}
