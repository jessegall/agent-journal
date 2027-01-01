<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Docker\Dto\VolumeRemoval;
use App\Engine\Docker\UnchangedVolumeRemover;
use App\Engine\Settings\Contracts\Settings;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\UnusedVolume;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Tries;

/**
 * Deletes the volumes that can be made again once an inspection found them unused again after the waiting days; nothing
 * when the journal holds no project, as its records may be missing.
 */
#[Tries(3), Backoff(5)]
#[Queue('long'), Connection('long')]
final class RemakeableVolumeCleanup implements BusMessage, ShouldQueue
{
    public const string WAITING_DAYS = 'projects.remakeable_volume_days';

    /**
     * Deletes each remakeable volume first seen before the waiting days, when it is still the one the inspection saw.
     */
    public function handle(UnchangedVolumeRemover $remover, Settings $settings): void
    {
        if (! Project::query()->exists()) {
            return;
        }

        $seenBefore = now()->subDays($settings->numberOf(self::WAITING_DAYS));
        $volumes = UnusedVolume::query()->withFaults([VolumeFault::LeftAfterWork])->seenBefore($seenBefore);

        foreach ($volumes->inPartsById() as $volume) {
            foreach ($volume->inspection as $inspection) {
                $remover->remove(new VolumeRemoval($inspection));
            }
        }
    }
}
