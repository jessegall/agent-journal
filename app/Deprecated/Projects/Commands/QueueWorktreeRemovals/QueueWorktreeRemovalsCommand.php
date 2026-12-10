<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\QueueWorktreeRemovals;

use App\Deprecated\Projects\ProjectCommand;

/**
 * Queues the removal of the worktrees waiting to be removed, one sweep's worth. Only the scheduler runs it, every
 * minute.
 *
 * @extends ProjectCommand<null>
 *
 * @deprecated
 */
final readonly class QueueWorktreeRemovalsCommand extends ProjectCommand
{
}
