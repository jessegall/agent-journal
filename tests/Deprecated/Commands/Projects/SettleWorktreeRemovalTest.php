<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Projects;

use App\Deprecated\Projects\Commands\SettleWorktreeRemoval\SettleWorktreeRemovalCommand;
use App\Deprecated\Projects\Enums\ProjectWorktreeStatus;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[TestsCommand(SettleWorktreeRemovalCommand::class)]
final class SettleWorktreeRemovalTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_late_receipt_cannot_remove_a_different_operation(): void
    {
        $folder = $this->journal->owner()->exportFolders(['orchard' => '/srv/orchard'])
            ->agent('Writer')->readyFolder('orchard', 'Orchard');
        $tree = $this->journal->agentCalled('Writer')->createProjectWorktree($folder);
        $oldOperation = $tree->operation_id;
        $tree->startRemoving();

        $this->journal->asSystem(new SettleWorktreeRemovalCommand($folder->project_id, $tree->id, $oldOperation, true));
        $this->assertSame(ProjectWorktreeStatus::Removing, $tree->refresh()->status);

        $this->journal->asSystem(new SettleWorktreeRemovalCommand($folder->project_id, $tree->id, $tree->operation_id, true));
        $this->assertSame(ProjectWorktreeStatus::Removed, $tree->refresh()->status);
    }
}
