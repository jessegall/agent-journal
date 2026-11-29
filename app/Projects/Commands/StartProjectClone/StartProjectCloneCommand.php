<?php

declare(strict_types=1);

namespace App\Projects\Commands\StartProjectClone;

use App\Accounts\Enums\CommandEntry;
use App\Attributes\Commands\Entry;
use App\Support\Command;

/**
 * Has the import's journal host clone the repository for the import's attempt; run by the journal itself once the
 * import is reserved or tried again, and by the import reconciler after a restart (internal, not exported).
 *
 * @extends Command<null>
 */
#[Entry(CommandEntry::HostControl)]
final readonly class StartProjectCloneCommand extends Command
{
    public function __construct(public string $importId, public int $attempt, public int $delivery = 0) {}
}
