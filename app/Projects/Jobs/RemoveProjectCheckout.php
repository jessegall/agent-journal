<?php

declare(strict_types=1);

namespace App\Projects\Jobs;

use App\Bus\Contracts\JournalCommands;
use App\Bus\Enums\CommandEntry;
use App\Projects\Commands\SettleWorktreeRemoval\SettleWorktreeRemovalCommand;
use App\Projects\Models\ProjectWorktree;
use App\Projects\Project\ProjectWorktreeService;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;

/**
 * Removes the checkout of one committed operation and settles it with the manager's receipt.
 */
final class RemoveProjectCheckout implements ShouldQueueAfterCommit
{
    use Queueable;

    public function __construct(public readonly string $treeId, public readonly string $operationId) {}

    /**
     * @return list<WithoutOverlapping>
     */
    public function middleware(): array
    {
        return [new WithoutOverlapping($this->operationId)->dontRelease()->expireAfter(300)];
    }

    public function handle(ProjectWorktreeService $worktrees, JournalCommands $commands): void
    {
        $tree = ProjectWorktree::findRemoval($this->treeId, $this->operationId);

        if ($tree === null) {
            return;
        }

        $receipt = $worktrees->removalReceipt($tree);

        if (! $receipt->replies($this->treeId, $this->operationId)) {
            return;
        }

        $command = new SettleWorktreeRemovalCommand(
            $receipt->treeId,
            $receipt->operationId,
            $receipt->isRemoved,
            $receipt->diagnostic,
        );

        $commands->runAsJournal(CommandEntry::DriverWorker, 'worktree removal', $command);
    }
}
