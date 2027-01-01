<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Dto\VolumeRemoval;
use App\Engine\Docker\UnchangedVolumeRemover;
use Carbon\CarbonInterface;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\UnusedVolume;

/**
 * Removes the volumes left after work that can be made again; none when the journal holds no project, as its records
 * may be missing.
 */
final readonly class RemakeableVolumeRemover
{
    public function __construct(private UnchangedVolumeRemover $remover) {}

    /**
     * Removes those first seen before the time, the longest unused first, until at least the bytes are free.
     *
     * @param  CarbonInterface  $seenBefore
     * @param  int  $bytes
     * @param  array<string, int>  $sizes  the bytes of each volume, by its name
     * @return int  the bytes that came back
     */
    public function removeSeenBefore(CarbonInterface $seenBefore, int $bytes, array $sizes): int
    {
        if (! Project::query()->exists()) {
            return 0;
        }

        $freed = 0;
        $volumes = UnusedVolume::query()->withFaults([VolumeFault::LeftAfterWork])->seenBefore($seenBefore);

        foreach ($volumes->inPartsById() as $volume) {
            foreach ($volume->inspection as $inspection) {
                if ($freed >= $bytes) {
                    return $freed;
                }

                // Docker refuses one in use, which holds up none of the others.
                if (rescue(fn (): bool => $this->remover->remove(new VolumeRemoval($inspection)), false)) {
                    $freed += array_sum(array_intersect_key($sizes, [$volume->name => true]));
                }
            }
        }

        return $freed;
    }
}
