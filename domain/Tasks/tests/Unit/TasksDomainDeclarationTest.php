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
            'ApplyTaskWaitsCommand',
            'TaskActivityLookup',
            'TaskAssignmentCompletion',
            'TaskAssignmentLookup',
            'TaskBlocked',
            'TaskCancelled',
            'TaskCard',
            'TaskCheckRecorded',
            'TaskDescribed',
            'TaskDetails',
            'TaskExecution',
            'TaskFilters',
            'TaskFinished',
            'TaskGraph',
            'TaskGraphChanged',
            'TaskGraphDestinations',
            'TaskGraphEdge',
            'TaskGraphLookup',
            'TaskGraphNode',
            'TaskGraphSuggestion',
            'TaskHistoryPage',
            'TaskHolderFilter',
            'TaskList',
            'TaskLogLine',
            'TaskLogPage',
            'TaskLogged',
            'TaskLookup',
            'TaskMissing',
            'TaskProgress',
            'TaskProgressCounter',
            'TaskProof',
            'TaskProofPage',
            'TaskRunEndEvent',
            'TaskStartCommitted',
            'TaskStarted',
            'TaskStateEvent',
            'TaskStatus',
            'TaskSummary',
            'TaskText',
            'TaskTransition',
            'TaskType',
            'TaskVisibility',
            'TaskWaitChange',
            'TaskWaitChanged',
            'TaskWaitLink',
            'TaskWaitLookup',
            'TaskWaitPair',
            'TaskWaitRefused',
            'TaskWaits',
        ]);
    }
}
