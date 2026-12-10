<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Routes;

use Domain\Integrations\Commands\IssueGithubHandover\IssueGithubHandoverCommand;
use Domain\Integrations\IntegrationsDomain;
use Domain\Integrations\Models\GithubHandover;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'integrations.github-handovers')]
final class IssueGithubHandoverControllerGithubHandoversPostTest extends GuardedRouteEntryTestCase
{
    public function test_the_line_fetches_the_handover_script_and_is_never_cached(): void
    {
        $journal = $this->journal->owner();

        $response = $this->actingAs($journal->ownerUser())->postJson(route('integrations.github-handovers'))
            ->assertOk();

        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $codeLine = (string) $response->json('codeLine');
        $this->assertMatchesRegularExpression('#^curl\s-fsSL\s\S+/integrations/github/[A-Za-z0-9_-]{43}\.sh\s\|\ssh$#', $codeLine);
        $this->assertSame(1, GithubHandover::query()->acrossActors()->count());
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(IntegrationsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->expects(IssueGithubHandoverCommand::class)
            ->reply(IssueGithubHandoverCommand::class, '01m8xmc94dngz5f91jwfys3r3n')
            ->hiddenFrom('Member');
    }
}
