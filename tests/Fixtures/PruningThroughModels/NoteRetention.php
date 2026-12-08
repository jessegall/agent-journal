<?php

declare(strict_types=1);

namespace Tests\Fixtures\PruningThroughModels;

use Carbon\CarbonImmutable;

/**
 * Deletes old notes beside the models: the check finds it.
 */
final readonly class NoteRetention
{
    public function prune(): int
    {
        return (int) Note::query()->where('created_at', '<', CarbonImmutable::now()->subDays(7))->delete();
    }
}
