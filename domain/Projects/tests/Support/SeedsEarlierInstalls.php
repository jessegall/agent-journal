<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Options\None;
use Domain\Projects\Commands\RecordUnusedVolumes\RecordUnusedVolumesCommand;
use Domain\Projects\Data\RecordUnusedVolumesData;
use Domain\Projects\Data\UnusedVolumeData;
use Domain\Projects\Enums\VolumeFault;

/**
 * Seeds the volumes earlier installs of the journal left, as an inspection finds them.
 */
trait SeedsEarlierInstalls
{
    /**
     * A volume an earlier install made on the day in December 2026, with what it was made for.
     */
    private static function leftBy(string $install, string $name, int $day, string $purpose = 'scratch'): VolumeInspection
    {
        $labels = [
            'journal.installation' => $install,
            'journal.purpose' => $purpose,
        ];

        return new VolumeInspection($name, "2026-12-{$day}T09:24:16Z", $labels);
    }

    /**
     * Records these volumes as all an inspection found.
     */
    private function recordLeft(VolumeInspection ...$volumes): void
    {
        $left = array_map(
            static fn (VolumeInspection $volume): UnusedVolumeData => UnusedVolumeData::of(
                $volume,
                VolumeFault::OtherJournal,
                new None(),
            ),
            array_values($volumes),
        );

        $this->dispatch(new RecordUnusedVolumesCommand(RecordUnusedVolumesData::new($left)));
    }
}
