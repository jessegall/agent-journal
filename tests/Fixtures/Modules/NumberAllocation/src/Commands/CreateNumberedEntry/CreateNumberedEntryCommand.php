<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\NumberAllocation\Commands\CreateNumberedEntry;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Command;
use Tests\Fixtures\Modules\NumberAllocation\Policies\NumberAllocationPolicy;

/**
 * Writes an entry in a group and answers its number; a refused write is refused after the entry is numbered and
 * saved, so its rollback is visible.
 *
 * @extends Command<int>
 */
#[HandledBy(CreateNumberedEntryHandler::class)]
#[Authorize(NumberAllocationPolicy::class, AccessType::Create)]
final readonly class CreateNumberedEntryCommand extends Command
{
    public function __construct(public string $groupId, public string $text, public bool $isRefusedAfterSave = false) {}
}
