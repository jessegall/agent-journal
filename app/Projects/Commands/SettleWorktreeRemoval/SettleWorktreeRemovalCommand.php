<?php

declare(strict_types=1);

namespace App\Projects\Commands\SettleWorktreeRemoval;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * @extends Command<null>
 */
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class SettleWorktreeRemovalCommand extends Command
{
    public function __construct(
        public string $treeId,
        public string $operationId,
        public bool $isRemoved,
        public string|null $diagnostic,
    ) {}
}
