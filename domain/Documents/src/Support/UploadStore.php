<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use Carbon\CarbonImmutable;
use Domain\Documents\Models\TextUpload;
use Illuminate\Database\Eloquent\Collection;

/**
 * Deletes the uploads whose time ran out, on the daily schedule.
 */
final readonly class UploadStore
{
    /**
     * Deletes every upload whose time ran out, a hundred at a time, whoever began it.
     */
    public function pruneExpired(): void
    {
        TextUpload::query()->acrossSessions()
            ->expiredAt(CarbonImmutable::now())
            ->chunkById(100, $this->deleteEach(...));
    }

    /**
     * @param  Collection<int, TextUpload>  $uploads
     */
    private function deleteEach(Collection $uploads): void
    {
        $uploads->each(fn (TextUpload $upload) => $upload->delete());
    }
}
