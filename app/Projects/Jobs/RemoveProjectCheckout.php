<?php

declare(strict_types=1);

namespace App\Projects\Jobs;

use App\Bus\Contracts\JournalCommands;
use App\Bus\Enums\CommandEntry;
use App\Projects\Commands\SettleWorktreeRemoval\SettleWorktreeRemovalCommand;
use App\Projects\Models\ProjectWorktree;
use App\Projects\Project\ProjectWorktreeService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/** Removes the checkout of one committed operation and settles it with the manager's receipt. */
final class RemoveProjectCheckout implements ShouldBeUnique, ShouldQueueAfterCommit
{
    use Queueable;

    public int $uniqueFor = 300;

    public function __construct(public readonly string $treeId, public readonly string $operationId) {}

    public function uniqueId(): string
    {
        return $this->operationId;
    }

    public function handle(ProjectWorktreeService $worktrees, JournalCommands $commands): void
    {
        $tree = ProjectWorktree::findRemoval($this->treeId, $this->operationId);

        if ($tree === null) {
            return;
        }

        $receipt = $worktrees->removalReceipt($tree);
        $command = new SettleWorktreeRemovalCommand($receipt);
        $commands->runAsJournal(CommandEntry::DriverWorker, 'worktree removal', $command);
    }
}
