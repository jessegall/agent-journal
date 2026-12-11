<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelCreateThenRead;

use Tests\Fixtures\ModelCreateThenRead\Track as TrackRecord;

final class TrackWriter
{
    public function duplicateRead(string $name): void
    {
        TrackRecord::createFor($name);
        $track = TrackRecord::query()->where('name', $name)->firstOrFail();
        $track->touch();
    }

    public function useCreatedRecord(string $name): void
    {
        $track = TrackRecord::createFor($name);
        $track->touch();
    }

    public function readInAnotherBlock(string $name, bool $isNew): void
    {
        if ($isNew) {
            TrackRecord::createFor($name);

            return;
        }

        $track = TrackRecord::query()->where('name', $name)->firstOrFail();
        $track->touch();
    }
}
