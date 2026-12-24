<?php

declare(strict_types=1);

namespace App\Drivers\Jobs;

use App\Drivers\DriverUpdater;
use App\Engine\Bus\Contracts\BusMessage;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Looks for newer releases of the drivers and brings those that work into use.
 */
final class RunDriverUpdate implements BusMessage, ShouldBeUnique, ShouldQueue
{
    /**
     * It builds images, so it runs on an image worker.
     */
    public string $connection = 'images';

    /**
     * The queue the image workers read.
     */
    public string $queue = 'images';

    /**
     * An image build may take longer than the queue worker's own time limit.
     */
    public int $timeout = 3600;

    /**
     * It runs once: the next look tries again.
     */
    public int $tries = 1;

    /**
     * How long a second request joins the first.
     */
    public int $uniqueFor = 3660;

    /**
     * Updates each driver.
     */
    public function handle(DriverUpdater $updater): void
    {
        $updater->update();
    }
}
