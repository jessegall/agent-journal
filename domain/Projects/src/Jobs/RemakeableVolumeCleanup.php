<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Settings\Contracts\Settings;
use Domain\Projects\Support\RemakeableVolumeRemover;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Tries;

/**
 * Deletes the volumes that can be made again once an inspection found them unused again after the waiting days.
 */
#[Tries(3), Backoff(5)]
#[Queue('long'), Connection('long')]
final class RemakeableVolumeCleanup implements BusMessage, ShouldQueue
{
    public const string WAITING_DAYS = 'projects.remakeable_volume_days';

    /**
     * Deletes each remakeable volume first seen before the waiting days, when it is still the one the inspection saw.
     */
    public function handle(RemakeableVolumeRemover $remover, Settings $settings): void
    {
        $seenBefore = now()->subDays($settings->numberOf(self::WAITING_DAYS));

        $remover->removeSeenBefore($seenBefore, PHP_INT_MAX, [], requireMeasurement: false);
    }
}
