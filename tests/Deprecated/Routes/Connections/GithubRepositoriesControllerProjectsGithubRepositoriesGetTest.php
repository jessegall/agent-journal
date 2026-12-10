<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Connections;

use Illuminate\Support\Facades\Http;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * Add project reads the repositories the owner's connected account reads, from every page it opens on; with no
 * connected account the list is empty and no provider is asked.
 */
#[TestsRoute('GET', 'connections.projects.github-repositories')]
final class GithubRepositoriesControllerProjectsGithubRepositoriesGetTest extends GuardedRouteEntryTestCase
{
    private const string ROUTE = 'connections.projects.github-repositories';

    public function test_without_a_connected_account_there_is_no_repository_and_no_provider_is_called(): void
    {
        Http::fake();

        $this->journal->owner()->get(self::ROUTE, ['page' => 1])
            ->assertOk()
            ->assertJsonPath('repositories', [])
            ->assertJsonPath('page', 1)
            ->assertJsonPath('hasNextPage', false);

        Http::assertNothingSent();
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)->hiddenFrom('Member');
    }
}
