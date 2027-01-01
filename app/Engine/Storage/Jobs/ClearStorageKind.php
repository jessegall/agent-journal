<?php

declare(strict_types=1);

namespace App\Engine\Storage\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\DockerUsageReader;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Storage\Commands\AnnounceStorageChange\AnnounceStorageChangeCommand;
use App\Engine\Storage\Contracts\StorageSource;
use App\Engine\Storage\Enums\StorageKind;
use App\Engine\Storage\StorageClearer;
use App\Engine\Storage\StorageReport;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Clears all of one kind that can be made again, and measures anew.
 */
#[Queue('long'), Connection('long')]
final class ClearStorageKind implements BusMessage, ShouldQueue
{
    public int $tries = 1;

    public int $timeout = 900;

    public function __construct(public readonly StorageKind $kind) {}

    /**
     * Clears the kind and records what each part takes now.
     */
    public function handle(
        Journal $journal,
        StorageClearer $clearer,
        StorageReport $report,
        DockerUsageReader $docker,
        CommandBus $commands,
    ): void {
        $sources = $journal->extensions()->implementing(StorageSource::class)->make();

        $clearer->clearKind($this->kind, PHP_INT_MAX, $sources);
        $report->requestClear($this->kind);

        $docker->forget();

        $report->measure($sources);

        $commands->dispatch(new AnnounceStorageChangeCommand());
    }
}
