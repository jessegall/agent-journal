<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\DeleteUnusedVolumes;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Models\UnusedVolume;
use Domain\Projects\Support\UnusedVolumeDeleter;
use Generator;

#[Handles(DeleteUnusedVolumesCommand::class)]
final readonly class DeleteUnusedVolumesHandler extends CommandHandler
{
    public function __construct(private UnusedVolumeDeleter $deleter) {}

    /**
     * Forgets each unused volume that may be deleted with the others, and yields the removal of each from Docker.
     *
     * @return Generator<int, BusMessage>
     */
    public function handle(): Generator
    {
        yield from $this->deleter->delete(UnusedVolume::query()->deletableTogether()->inPartsById());
    }
}
