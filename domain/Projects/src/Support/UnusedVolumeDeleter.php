<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Events\UnusedVolumesDeleted;
use Domain\Projects\Jobs\RemoveUnusedVolume;
use Domain\Projects\Models\UnusedVolume;
use Generator;
use Illuminate\Container\Attributes\Scoped;

/**
 * Deletes unused volumes: each is forgotten at once, and removed from Docker after that.
 */
#[Scoped]
final readonly class UnusedVolumeDeleter
{
    /**
     * Forgets the volumes, and yields the removal of each from Docker.
     *
     * @param  iterable<int, UnusedVolume>  $volumes
     * @return Generator<int, BusMessage>
     */
    public function delete(iterable $volumes): Generator
    {
        foreach ($volumes as $volume) {
            $volume->delete();

            foreach ($volume->inspection as $inspection) {
                yield new RemoveUnusedVolume($inspection);
            }
        }

        yield new UnusedVolumesDeleted();
    }
}
