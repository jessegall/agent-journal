<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use Domain\Chat\Contracts\Docking\DockedSourceQuery as DockedSourceQueryContract;
use Domain\Chat\Models\DockEntry;
use Domain\Chat\Support\Cards\DockIdentity;

/**
 * A source is docked while some chat holds a entry of it.
 */
final readonly class DockedSourceQuery implements DockedSourceQueryContract
{
    private const int INBOX_LIMIT = 100;

    public function isDocked(DockIdentity $source): bool
    {
        return DockEntry::query()->ofSource($source)->exists();
    }

    public function inboxesDocking(DockIdentity $source): array
    {
        $inboxIds = DockEntry::query()->ofSource($source)->limit(self::INBOX_LIMIT)->pluck('inbox_id')->all();

        $ids = array_map(strval(...), $inboxIds);

        return array_values($ids);
    }
}
