<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Connections;

use App\Deprecated\Projects\Commands\RemoveProject\RemoveProjectCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner removes an exported project; no one else may.
 */
#[TestsRoute('DELETE', 'connections.projects.remove')]
final class RemoveProjectControllerProjectsRemoveDeleteTest extends GuardedRouteEntryTestCase
{
    public function test_a_disconnected_project_lands_on_the_list_without_it(): void
    {
        $journal = $this->journal->owner();
        $linked = $journal->linkedFolder('/Users/lee/tunler', 'lees-mac');

        $this->actingAs($journal->ownerUser())
            ->delete(route('connections.projects.remove', ['project' => $linked->project_id]))
            ->assertRedirect(route('connections.projects', absolute: false));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $project = $journal->owner()->user('Member')->linkedFolder('/Users/lee/tunler', 'lees-mac')->project_id;

        return RouteCall::as(Caller::User)
            ->parameters(['project' => $project])
            ->payload([])
            ->expects(RemoveProjectCommand::class, ['projectId' => $project])
            ->hiddenFrom('Member');
    }
}
