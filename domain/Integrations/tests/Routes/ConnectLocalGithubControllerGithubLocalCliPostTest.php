<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Routes;

use App\Deprecated\Http\Handover\OneTimeCode;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use App\Deprecated\Support\Time\Contracts\ServerClock;
use Domain\Integrations\Commands\IssueGithubHandover\IssueGithubHandoverCommand;
use Domain\Integrations\IntegrationsDomain;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'integrations.github-local-cli')]
final class ConnectLocalGithubControllerGithubLocalCliPostTest extends GuardedRouteEntryTestCase
{
    use UsesTemporaryRootFolders;

    public function test_authorizing_the_local_login_leaves_a_request_for_the_host_runner(): void
    {
        $this->arrange($this->journal);
        $this->actingAs($this->journal->ownerUser())->post(route('integrations.github-local-cli'))->assertRedirect();

        $request = $this->app->make(FileService::class)->readWhenPresent(
            FilePath::in(RootFolder::Project, 'storage/installation/github-cli/requested'),
        )->get();
        $this->assertMatchesRegularExpression('/^'.OneTimeCode::PATTERN.'$/D', trim($request));
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(IntegrationsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');
        $this->useTemporaryFolderFor(RootFolder::Project);
        $clock = $this->app->make(ServerClock::class);
        $this->app->make(FileService::class)->write(
            FilePath::in(RootFolder::Project, 'storage/installation/github-cli/available'),
            (string) $clock->now()->getTimestamp(),
        );

        return RouteCall::as(Caller::User)
            ->expects(IssueGithubHandoverCommand::class)
            ->reply(IssueGithubHandoverCommand::class, '01m8xmc94dngz5f91jwfys3r3n')
            ->hiddenFrom('Member');
    }
}
