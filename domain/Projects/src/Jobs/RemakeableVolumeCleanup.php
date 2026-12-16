<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Docker\Dto\VolumeRemoval;
use App\Engine\Docker\UnchangedVolumeRemover;
use App\Engine\Settings\Settings;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\UnusedVolume;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Deletes the volumes that can be made again once an inspection found them unused again after the waiting days; nothing
 * when the journal holds no project, as its records may be missing.
 */
final class RemakeableVolumeCleanup implements BusMessage, ShouldQueue
{
    /**
     * The waiting days.
     */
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
        $volumes = UnusedVolume::query()->withFaults([VolumeFault::LeftAfterWork])->seenBefore($seenBefore)->get();

        foreach ($volumes as $volume) {
            foreach ($volume->inspection as $inspection) {
                $remover->remove(VolumeRemoval::from(['volume' => $inspection]));
            }
        }
    }
}
