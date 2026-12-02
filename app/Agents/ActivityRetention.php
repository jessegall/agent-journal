<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Models\ActivityEntry;

/**
 * Keeps of each environment's activity only its newest entries, up to the kept limit.
 */
final readonly class ActivityRetention
{
    public function prune(): void
    {
        ActivityEntry::query()->pastKeptLimit()->delete();
    }
}
