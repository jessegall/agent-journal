<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Unit;

use Domain\Comments\CommentsDomain;
use Domain\Tasks\TasksDomain;
use PHPUnit\Framework\TestCase;
use Tests\Support\Assertions\AssertsDomainDeclarations;

/**
 * The Tasks domain describes itself, requires only the domains that were approved and exports its listed types.
 */
final class TasksDomainDeclarationTest extends TestCase
{
    use AssertsDomainDeclarations;

    public function test_it_describes_itself_requires_only_what_was_approved_and_exports_its_listed_types(): void
    {
        $this->assertDeclares(new TasksDomain(), [CommentsDomain::class], [
            'TaskStarted',
            'TaskDescribed',
            'TaskFinished',
            'TaskBlocked',
            'TaskCancelled',
            'TaskProgressCounter',
            'TaskProgress',
            'TaskVisibility',
            'TaskSummary',
            'TaskStateEvent',
            'TaskRunEndEvent',
            'TaskMissing',
            'TaskAssignmentResolver',
            'TaskAssignmentCompletion',
            'TaskCard',
            'TaskFilters',
            'TaskGraph',
            'TaskGraphDestinations',
            'TaskGraphEdge',
            'TaskGraphNode',
            'TaskGraphResolver',
            'TaskGraphSuggestion',
            'TaskList',
            'TaskStatus',
            'TaskResolver',
            'TaskExecution',
            'TaskDetails',
            'TaskText',
            'TaskType',
            'TaskHolderFilter',
            'TaskStartCommitted',
            'TaskHistoryPage',
            'TaskTransition',
            'TaskLogged',
            'TaskActivityResolver',
            'TaskLogPage',
            'TaskLogLine',
            'TaskCheckRecorded',
            'TaskProofPage',
            'TaskProof',
            'TaskWaitChanged',
            'TaskWaitResolver',
            'TaskWaits',
            'TaskWaitLink',
            'TaskWaitChange',
            'ApplyTaskWaitsCommand',
            'TaskWaitPair',
            'TaskGraphChanged',
            'TaskWaitRefused',
        ]);
    }
}
