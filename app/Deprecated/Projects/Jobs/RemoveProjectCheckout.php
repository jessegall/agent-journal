<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Jobs;

use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Deprecated\Projects\Commands\SettleWorktreeRemoval\SettleWorktreeRemovalCommand;
use App\Deprecated\Projects\Data\WorktreeReceiptData;
use App\Deprecated\Projects\Models\ProjectWorktree;
use App\Deprecated\Projects\Project\ProjectWorktreeService;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;

/**
 * Removes the checkout of one committed operation and settles it with the manager's receipt.
 *
 * @deprecated
 */
final class RemoveProjectCheckout implements ShouldQueueAfterCommit
{
    use Queueable;

    public function __construct(
        public readonly string $projectId,
        public readonly string $treeId,
        public readonly string $operationId,
    ) {}

    /**
     * @return list<WithoutOverlapping>
     */
    public function middleware(): array
    {
        return [new WithoutOverlapping($this->operationId)->dontRelease()->expireAfter(300)];
    }

    public function handle(ProjectWorktreeService $worktrees, JournalCommandDispatcher $commands): void
    {
        $project = ProjectResolver::one($this->projectId)->resolve();
        $found = $project->worktreeOf($this->treeId)->filter($this->isRemovedHere(...));
        $receipt = $found->map($worktrees->removalReceipt(...))->filter($this->repliesHere(...));

        if ($receipt->isDefined()) {
            $this->settleRemoval($commands, $receipt->get());
        }
    }

    /**
     * Whether the host's receipt answers this job's removal of this worktree.
     */
    private function repliesHere(WorktreeReceiptData $receipt): bool
    {
        return $receipt->replies($this->treeId, $this->operationId);
    }

    private function settleRemoval(JournalCommandDispatcher $commands, WorktreeReceiptData $receipt): void
    {
        $command = new SettleWorktreeRemovalCommand(
            $this->projectId,
            $receipt->treeId,
            $receipt->operationId,
            $receipt->isRemoved,
            $receipt->diagnostic,
        );

        $commands->run('worktree removal', $command);
    }

    /**
     * Whether this operation is the one removing the worktree.
     */
    private function isRemovedHere(ProjectWorktree $tree): bool
    {
        return $tree->isRemovingFor($this->operationId);
    }
}
