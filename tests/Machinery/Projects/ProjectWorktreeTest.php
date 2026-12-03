<?php

declare(strict_types=1);

namespace Tests\Machinery\Projects;

use App\Projects\Data\WorktreeReceiptData;
use App\Projects\Enums\ProjectWorktreeStatus;
use App\Projects\Models\Environment;
use App\Projects\Models\ProjectWorktree;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * An agent's worktree is reserved once per project and environment on its own branch and path, becomes ready only on
 * the answer to its current operation, keeps the base commit it was first made from, and fails with the diagnostic.
 */
#[TestsMachinery(ProjectWorktree::class)]
final class ProjectWorktreeTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_worktree_is_reserved_once_and_settled_only_by_its_current_operation(): void
    {
        $folder = $this->journal->owner()->exportFolders(['orchard' => '/srv/orchard'])->idleAgent('Writer')
            ->readyFolder('orchard', 'Orchard');
        $agentId = $this->journal->agentCalled('Writer')->id;
        $environmentId = Environment::findDefaultOf($folder->project_id)->id;

        $tree = ProjectWorktree::create($folder, $environmentId, $agentId);
        $twice = ProjectWorktree::create($folder, $environmentId, $agentId);
        $tree->settle($this->receipt($tree, 'another-operation', null));

        $this->assertSame($tree->id, $twice->id);
        $this->assertSame(ProjectWorktreeStatus::Preparing, $tree->status);

        $tree->settle($this->receipt($tree, $tree->operation_id, null));

        $this->assertTrue($tree->isReadyFor($folder));
        $this->assertSame(["journal/{$environmentId}/{$agentId}", 'base-1'], [$tree->branch, $tree->base_commit]);
    }

    public function test_a_failed_answer_keeps_its_diagnostic_and_requests_to_be_made_again(): void
    {
        $folder = $this->journal->owner()->exportFolders(['orchard' => '/srv/orchard'])->idleAgent('Writer')
            ->readyFolder('orchard', 'Orchard');
        $tree = ProjectWorktree::create(
            $folder,
            Environment::findDefaultOf($folder->project_id)->id,
            $this->journal->agentCalled('Writer')->id,
        );

        $tree->settle($this->receipt($tree, $tree->operation_id, 'not_a_plain_git_checkout'));

        $this->assertSame([ProjectWorktreeStatus::Failed, 'not_a_plain_git_checkout'], [$tree->status, $tree->diagnostic]);
        $this->assertTrue($tree->needsPreparingFor($folder));
    }

    private function receipt(ProjectWorktree $tree, string $operationId, string|null $diagnostic): WorktreeReceiptData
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
