<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Projects\Commands\RemoveProjectWorktree\RemoveProjectWorktreeCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner removes an agent's worktree; no one else may.
 */
#[TestsRoute('DELETE', 'connections.worktrees.remove')]
final class RemoveProjectWorktreeControllerWorktreesRemoveDeleteTest extends GuardedRouteEntryTestCase
{
    private const string TREE = '01m7y41pesrb3jvbxmhd5ssfer';

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['tree' => self::TREE])
            ->payload([])
            ->expects(RemoveProjectWorktreeCommand::class, ['worktreeId' => self::TREE])
            ->hiddenFrom('Member');
    }
}
