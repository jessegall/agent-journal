<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Dto\VolumeRemoval;
use App\Engine\Docker\UnchangedVolumeRemover;
use Carbon\CarbonInterface;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\UnusedVolume;
use Generator;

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
     * @param  bool  $requireMeasurement
     * @return int the bytes that came back
     */
    public function removeSeenBefore(
        CarbonInterface $seenBefore,
        int $bytes,
        array $sizes,
        bool $requireMeasurement = true,
    ): int {
        $freed = 0;

        foreach (self::candidates($seenBefore, $sizes, $requireMeasurement) as $volume) {
            if ($freed >= $bytes) {
                break;
            }

            foreach ($volume->inspection as $inspection) {
                // Docker refuses one in use, which holds up none of the others.
                if (rescue(fn (): bool => $this->remover->remove(new VolumeRemoval($inspection)), false)) {
                    $freed += array_sum(array_intersect_key($sizes, [$volume->name => true]));
                }
            }
        }

        return $freed;
    }

    /**
     * The measured bytes of volumes left after work that can be cleared.
     *
     * @param  CarbonInterface  $seenBefore
     * @param  array<string, int>  $sizes
     * @return int
     */
    public function clearableBytes(CarbonInterface $seenBefore, array $sizes): int
    {
        $bytes = 0;

        foreach (self::candidates($seenBefore, $sizes) as $volume) {
            $bytes += $sizes[$volume->name];
        }

        return $bytes;
    }

    /**
     * The measured leftovers with an inspection that allows clearing.
     *
     * @param  CarbonInterface  $seenBefore
     * @param  array<string, int>  $sizes
     * @param  bool  $requireMeasurement
     * @return Generator<int, UnusedVolume>
     */
    private static function candidates(
        CarbonInterface $seenBefore,
        array $sizes,
        bool $requireMeasurement = true,
    ): Generator {
        if (! Project::query()->exists()) {
            return;
        }

        $volumes = UnusedVolume::query()
            ->whereNotNull('inspection')
            ->withFaults([VolumeFault::LeftAfterWork])
            ->seenBefore($seenBefore);

        if ($requireMeasurement) {
            $volumes->whereIn('name', array_keys($sizes));
        }

        yield from $volumes->inPartsById();
    }
}
