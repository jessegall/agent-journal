<?php

declare(strict_types=1);

namespace App\Projects\Commands\SettleWorktreeRemoval;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Projects\ProjectCommand;

/**
 * @extends ProjectCommand<null>
 */
#[HandledBy(SettleWorktreeRemovalHandler::class)]
#[CommandEntryAttribute(CommandEntry::DriverWorker, 'worktree removal')]
final readonly class SettleWorktreeRemovalCommand extends ProjectCommand
{
    public function __construct(
        public string $projectId,
        public string $treeId,
        public string $operationId,
        public bool $isRemoved,
        public string|null $diagnostic = null,
    ) {}
}
