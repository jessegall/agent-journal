<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\NumberAllocation\Commands\CreateNumberedEntry;

use App\Deprecated\Bus\Command;

/**
 * Writes an entry in a group and answers its number; a refused write is refused after the entry is numbered and
 * saved, so its rollback is visible.
 *
 * @extends Command<int>
 */
final readonly class CreateNumberedEntryCommand extends Command
{
    public function __construct(public string $groupId, public string $text, public bool $isRefusedAfterSave = false) {}
}
