<?php

declare(strict_types=1);

namespace Domain\Metrics\Tests\Commands;

use App\Engine\Actors\Contracts\CurrentActor;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Domain\Metrics\Commands\StoreMetricPoints\StoreMetricPointsCommand;
use Domain\Metrics\Dto\MetricBatch;
use Domain\Metrics\Dto\MetricLabels;
use Domain\Metrics\Dto\PointDraft;
use Domain\Metrics\Models\Metric;
use Domain\Metrics\Tests\Support\SeedsMetrics;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\Uid\Ulid;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\HookDatabase;
use Throwable;

#[TestSubject(StoreMetricPointsCommand::class)]
final class StoreMetricPointsTest extends EngineTestCase
{
    use SeedsMetrics;

    private const int WRITERS = 40;

    /**
     * How many places the writers have between them, so some of them send the same number.
     */
    private const int PLACES = 35;

    public function test_forty_writers_at_once_save_every_number_once(): void
    {
        $this->actor();
        $this->workInProject();

        $folder = sys_get_temp_dir().'/metric-writers-'.getmypid();

        File::ensureDirectoryExists($folder);

        // The writers are processes of their own, so what they write and read is committed.
        DB::commit();

        try {
            $this->writeAtOnce($folder);

            $answers = array_map(static fn (string $path): string => File::get($path), File::files($folder));

            $this->assertSame(array_fill(0, self::WRITERS, 'saved'), $answers);
            $this->assertSame(1, Metric::query()->count());
            $this->assertSame(self::PLACES, $this->metric('Visitors')->points()->count());
        } finally {
            File::deleteDirectory($folder);

            // What was committed stays, so the next test makes the database anew.
            HookDatabase::invalidateMigrationDigest(DB::connection());
            RefreshDatabaseState::$migrated = false;

            DB::beginTransaction();
        }
    }

    public function test_a_number_the_journal_sends_by_itself_is_marked_as_fed(): void
    {
        $this->actor();
        $this->workInProject();

        $current = $this->app->make(CurrentActor::class);

        $current->actingAsJournal(fn () => $this->dispatch(new StoreMetricPointsCommand($this->batch(1))));

        $this->assertTrue($this->metric('Visitors')->points()->sole()->is_fed);
    }

    private function writeAtOnce(string $folder): void
    {
        DB::disconnect();

        $writers = [];

        for ($writer = 0; $writer < self::WRITERS; $writer++) {
            $pid = pcntl_fork();

            if ($pid === 0) {
                $this->writeAndEnd($folder, $writer);
            }

            $writers[] = $pid;
        }

        foreach ($writers as $pid) {
            pcntl_waitpid($pid, $status);
        }
    }

    /**
     * Saves one number and ends the process at once, so it runs none of what the test run does as it ends.
     */
    private function writeAndEnd(string $folder, int $writer): never
    {
        // A fork inherits Symfony's last ULID. Start from an earlier timestamp so the first real ID uses fresh randomness.
        Ulid::generate(new DateTimeImmutable('@0'));

        try {
            $this->dispatch(new StoreMetricPointsCommand($this->batch($writer % self::PLACES)));

            File::put("{$folder}/{$writer}", 'saved');
        } catch (Throwable $failure) {
            File::put("{$folder}/{$writer}", $failure::class.': '.$failure->getMessage());
        }

        posix_kill(posix_getpid(), SIGKILL);

        exit;
    }

    private function batch(int $place): MetricBatch
    {
        $labels = MetricLabels::sorted(['place' => $place]);
        $draft = new PointDraft('1', CarbonImmutable::parse('2026-12-01T00:00:00Z'), false, $labels);

        return new MetricBatch('Visitors', [$draft]);
    }
}
