<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Projects;

use App\Deprecated\Projects\Data\WorktreeReceiptData;
use App\Deprecated\Projects\Enums\ProjectWorktreeStatus;
use App\Deprecated\Projects\Models\ProjectWorktree;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * An agent's worktree is reserved on its own branch and path, becomes ready only on
 * the answer to its current operation, keeps the base commit it was first made from, and fails with the diagnostic.
 */
#[TestsMachinery(ProjectWorktree::class)]
final class ProjectWorktreeTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_worktree_is_settled_only_by_its_current_operation(): void
    {
        $folder = $this->journal->owner()->exportFolders(['orchard' => '/srv/orchard'])->idleAgent('Writer')
            ->readyFolder('orchard', 'Orchard');
        $agent = $this->journal->agentCalled('Writer');
        $agentId = $agent->id;
        $projectId = $folder->project_id;

        $tree = $agent->createProjectWorktree($folder);
        $tree->settle($this->receipt($tree, 'another-operation'));

        $this->assertSame(ProjectWorktreeStatus::Preparing, $tree->status);

        $tree->settle($this->receipt($tree, $tree->operation_id));

        $this->assertTrue($tree->isReadyFor($folder));
        $this->assertSame(["journal/{$projectId}/{$agentId}", 'base-1'], [$tree->branch, $tree->base_commit]);
    }

    public function test_a_failed_reply_keeps_its_diagnostic_and_requests_to_be_made_again(): void
    {
        $folder = $this->journal->owner()->exportFolders(['orchard' => '/srv/orchard'])->idleAgent('Writer')
            ->readyFolder('orchard', 'Orchard');
        $tree = $this->journal->agentCalled('Writer')->createProjectWorktree($folder);

        $tree->settle($this->receipt($tree, $tree->operation_id, 'not_a_plain_git_checkout'));

        $this->assertSame([ProjectWorktreeStatus::Failed, 'not_a_plain_git_checkout'], [$tree->status, $tree->diagnostic]);
        $this->assertTrue($tree->needsPreparingFor($folder));
    }

    private function receipt(ProjectWorktree $tree, string $operationId, string|null $diagnostic = null): WorktreeReceiptData
    {
        return new WorktreeReceiptData(
            $operationId,
            $tree->id,
            $diagnostic === null ? $tree->branch : null,
            $diagnostic === null ? 'base-1' : null,
            $tree->relative_path,
            $diagnostic,
        );
    }
}
