<?php

declare(strict_types=1);

namespace Tests\Unit\Sessions;

use App\Values\StopCondition;
use Tests\TestCase;

/**
 * A worktree agent's clean-worktree check runs in its own checkout and is told that checkout and the branch its work
 * must sit on, so it judges the agent's worktree, never the shared root (story 'Keep a worker branch').
 */
final class StopConditionCheckoutTest extends TestCase
{
    public function test_the_clean_worktree_check_is_told_the_checkout_and_the_branch(): void
    {
        $checkout = '/srv/shop/.journal/worktrees/env/agent';
        $run = StopCondition::cleanWorktree()->runInCheckout($checkout, 'journal/env/agent');

        $this->assertSame(
            ['/opt/journal/bin/journal-check', 'worktree-clean', $checkout, 'journal/env/agent'],
            $run->argv,
        );
    }

    public function test_a_direct_agent_is_checked_as_before(): void
    {
        $run = StopCondition::cleanWorktree()->runInCheckout('/srv/shop', null);

        $this->assertSame(['/opt/journal/bin/journal-check', 'worktree-clean'], $run->argv);
    }
}
