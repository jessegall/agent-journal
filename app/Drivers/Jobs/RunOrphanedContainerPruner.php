<?php

declare(strict_types=1);

namespace App\Drivers\Jobs;

use App\Drivers\Enums\PruneTrigger;
use App\Drivers\OrphanedContainerPruner;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class RunOrphanedContainerPruner implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 15;

    public function __construct(public readonly PruneTrigger $scan) {}

    public function handle(OrphanedContainerPruner $inventory): void
    {
        $inventory->scan($this->scan, CarbonImmutable::now());
    }
}
