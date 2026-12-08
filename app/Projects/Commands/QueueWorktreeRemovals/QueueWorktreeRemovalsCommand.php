<?php

declare(strict_types=1);

namespace App\Projects\Commands\QueueWorktreeRemovals;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Projects\ProjectCommand;

/**
 * Queues the removal of the worktrees waiting to be removed, one sweep's worth. Only the scheduler runs it, every
 * minute.
 *
 * @extends ProjectCommand<null>
 */
#[HandledBy(QueueWorktreeRemovalsHandler::class)]
#[CommandEntryAttribute(CommandEntry::EngineCleanup, 'worktree removal')]
final readonly class QueueWorktreeRemovalsCommand extends ProjectCommand {}
