<?php

declare(strict_types=1);

namespace App\Projects\Jobs;

use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Routines\Exceptions\RoutineActionWaiting;
use App\Projects\Commands\SettleWorktreeRemoval\SettleWorktreeRemovalCommand;
use App\Projects\Data\WorktreeReceiptData;
use App\Projects\Project\ProjectWorktreeService;
use App\Resolvers\Projects\ProjectWorktreeResolver;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;

/**
 * Removes the checkout of one committed operation and settles it with the manager's receipt.
 */
final class RemoveProjectCheckout implements ShouldQueueAfterCommit
{
    use Queueable;

    private const int RECHECK_SECONDS = 5;

    public function __construct(public readonly string $treeId, public readonly string $operationId) {}

    /**
     * @return list<WithoutOverlapping>
     */
    public function middleware(): array
    {
        return [new WithoutOverlapping($this->operationId)->dontRelease()->expireAfter(300)];
    }

    public function handle(ProjectWorktreeService $worktrees, JournalCommandDispatcher $commands): void
    {
        $found = ProjectWorktreeResolver::removingByOperation($this->treeId, $this->operationId)->optional()->resolve();

        if ($found->isEmpty()) {
            return;
        }

        $tree = $found->get();

        try {
            $receipt = $worktrees->removalReceipt($tree);
        } catch (RoutineActionWaiting) {
            $this->release(self::RECHECK_SECONDS);

            return;
        }

        if (! $receipt->replies($this->treeId, $this->operationId)) {
            return;
        }

        $this->settleRemoval($commands, $receipt);
    }

    private function settleRemoval(JournalCommandDispatcher $commands, WorktreeReceiptData $receipt): void
    {
        $command = new SettleWorktreeRemovalCommand(
            $receipt->treeId,
            $receipt->operationId,
            $receipt->isRemoved,
            $receipt->diagnostic,
        );

        $commands->run($command);
    }
}
