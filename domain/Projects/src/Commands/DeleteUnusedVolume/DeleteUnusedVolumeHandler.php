<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\DeleteUnusedVolume;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Events\UnusedVolumesDeleted;
use Domain\Projects\Jobs\RemoveUnusedVolume;
use Domain\Projects\Models\UnusedVolume;
use Generator;

#[Handles(DeleteUnusedVolumeCommand::class)]
final readonly class DeleteUnusedVolumeHandler extends CommandHandler
{
    /**
     * Forgets the volume and yields its removal from Docker.
     *
     * @param  UnusedVolume  $volume
     * @return Generator<int, BusMessage>
     */
    public function handle(UnusedVolume $volume): Generator
    {
        $volume->delete();

        foreach ($volume->inspection as $inspection) {
            yield new RemoveUnusedVolume($inspection);
        }

        yield new UnusedVolumesDeleted();
    }
}
