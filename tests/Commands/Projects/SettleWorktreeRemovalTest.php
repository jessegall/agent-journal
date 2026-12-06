<?php

declare(strict_types=1);

namespace Tests\Commands\Projects;

use App\Projects\Commands\SettleWorktreeRemoval\SettleWorktreeRemovalCommand;
use App\Projects\Enums\ProjectWorktreeStatus;
use App\Projects\Models\ProjectWorktree;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsCommand(SettleWorktreeRemovalCommand::class)]
final class SettleWorktreeRemovalTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_late_receipt_cannot_remove_a_different_operation(): void
    {
        $folder = $this->journal->owner()->exportFolders(['orchard' => '/srv/orchard'])
            ->agent('Writer')->readyFolder('orchard', 'Orchard');
        $tree = ProjectWorktree::create($folder, $this->journal->agentCalled('Writer')->id) ?? $this->fail('The worktree was not reserved.');
        $oldOperation = $tree->operation_id;
        $tree->startRemoving();

        $this->journal->asSystem(new SettleWorktreeRemovalCommand($tree->id, $oldOperation, true, null));
        $this->assertSame(ProjectWorktreeStatus::Removing, $tree->refresh()->status);

        $this->journal->asSystem(new SettleWorktreeRemovalCommand($tree->id, $tree->operation_id, true, null));
        $this->assertSame(ProjectWorktreeStatus::Removed, $tree->refresh()->status);
    }
}
