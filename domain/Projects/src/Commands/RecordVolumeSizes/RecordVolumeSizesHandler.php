<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RecordVolumeSizes;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\RecordVolumeSizesData;
use Domain\Projects\Events\UnusedVolumesMeasured;
use Domain\Projects\Models\UnusedVolume;
use Generator;

#[Handles(RecordVolumeSizesCommand::class)]
final readonly class RecordVolumeSizesHandler extends CommandHandler
{
    /**
     * Gives each volume without a size the one that was measured.
     *
     * @param  RecordVolumeSizesData  $data
     * @return Generator<int, UnusedVolumesMeasured>
     */
    public function handle(RecordVolumeSizesData $data): Generator
    {
        UnusedVolume::recordSizes($data->sizes);

        yield new UnusedVolumesMeasured();
    }
}
