<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Connections;

use App\Deprecated\Projects\Commands\RemoveProjectWorktree\RemoveProjectWorktreeCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner removes an agent's worktree; no one else may.
 */
#[TestsRoute('DELETE', 'connections.worktrees.remove')]
final class RemoveProjectWorktreeControllerWorktreesRemoveDeleteTest extends GuardedRouteEntryTestCase
{
    private const string PROJECT = '01m7y41pesrb3jvbxmhd5ssfeq';

    private const string TREE = '01m7y41pesrb3jvbxmhd5ssfer';

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['project' => self::PROJECT, 'tree' => self::TREE])
            ->payload([])
            ->expects(RemoveProjectWorktreeCommand::class, ['projectId' => self::PROJECT, 'worktreeId' => self::TREE])
            ->hiddenFrom('Member');
    }
}
