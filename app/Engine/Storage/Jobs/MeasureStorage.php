<?php

declare(strict_types=1);

namespace App\Engine\Storage\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\DockerUsageReader;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Storage\Commands\AnnounceStorageChange\AnnounceStorageChangeCommand;
use App\Engine\Storage\Contracts\StorageSource;
use App\Engine\Storage\DiskWatch;
use App\Engine\Storage\Events\StorageStayedOverLimit;
use App\Engine\Storage\StorageClearer;
use App\Engine\Storage\StorageReport;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Measures what every part of the journal takes on the disk, and makes room when it takes too much.
 */
#[RunEvery(60)]
#[Queue('long'), Connection('long')]
final class MeasureStorage implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 900;

    /**
     * How long, in seconds, the job of a killed worker holds back the next one.
     */
    public int $uniqueFor = 900;

    /**
     * Records the shares of each source, clears what can be made again while too much is taken, and measures anew.
     */
    public function handle(
        Journal $journal,
        StorageReport $report,
        StorageClearer $clearer,
        DockerUsageReader $docker,
        Dispatcher $events,
        DiskWatch $disks,
        CommandBus $commands,
    ): void {
        $sources = $journal->extensions()->implementing(StorageSource::class)->make();

        $report->keepOnly(array_map(static fn (StorageSource $source): string => $source::class, $sources));

        $docker->forget();

        $report->measure($sources);

        $space = $clearer->space();

        foreach ($space as $measured) {
            $report->recordDisk($measured);
        }

        $disks->look();

        $diskShortage = $clearer->diskShortageBytes($space);
        $needed = max($clearer->overLimitBytes(), $diskShortage);

        if ($needed === 0) {
            $report->recordOverLimit(false);

            $commands->dispatch(new AnnounceStorageChangeCommand());

            return;
        }

        $freed = $clearer->clear($needed, $sources);

        if ($freed < $diskShortage) {
            $report->delayDiskCleanup();
        }

        if ($freed > 0) {
            $docker->forget();

            $report->measure($sources);
        }

        // What clearing could not bring under the limit is told once, until it was under it again.
        if ($report->recordOverLimit($clearer->overLimitBytes() > 0)) {
            $events->dispatch(new StorageStayedOverLimit('storage-short:'.CarbonImmutable::now()->getTimestamp()));
        }

        $commands->dispatch(new AnnounceStorageChangeCommand());
    }
}
