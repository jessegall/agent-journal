<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Projects\Commands\RemoveProject\RemoveProjectCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner removes an exported project; no one else may.
 */
#[TestsRoute('DELETE', 'connections.projects.remove')]
final class RemoveProjectControllerProjectsRemoveDeleteTest extends GuardedRouteEntryTestCase
{
    private const string PROJECT = '01m7y41pesrb3jvbxmhd5ssfer';

    private const string AGENT = '01m7y41pesrb3jvbxmhd5ssfes';

    private const string CHANGE = '01m7y41pesrb3jvbxmhd5ssfet';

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
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['project' => self::PROJECT])
            ->payload([])
            ->expects(RemoveProjectCommand::class, ['projectId' => self::PROJECT])
            ->hiddenFrom('Member');
    }
}
