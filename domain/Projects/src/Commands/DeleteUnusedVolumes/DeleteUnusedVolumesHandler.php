<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\DeleteUnusedVolumes;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Events\UnusedVolumesDeleted;
use Domain\Projects\Jobs\RemoveUnusedVolume;
use Domain\Projects\Models\UnusedVolume;
use Generator;

#[Handles(DeleteUnusedVolumesCommand::class)]
final readonly class DeleteUnusedVolumesHandler extends CommandHandler
{
    /**
     * Forgets each unused volume that may be deleted with the others, and yields the removal of each from Docker.
     *
     * @return Generator<int, BusMessage>
     */
    public function handle(): Generator
    {
        foreach (UnusedVolume::query()->deletableTogether()->get() as $volume) {
            $volume->delete();

            foreach ($volume->inspection as $inspection) {
                yield new RemoveUnusedVolume($inspection);
            }
        }

        yield new UnusedVolumesDeleted();
    }
}
