<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Routes;

use App\Support\Data\RecordIdentity;
use App\Support\Files\Enums\RootFolder;
use Domain\Integrations\Commands\HandOverGithubLogin\HandOverGithubLoginCommand;
use Domain\Integrations\Enums\CredentialSource;
use Domain\Integrations\Exceptions\GithubHandoverRefused;
use Domain\Integrations\IntegrationsDomain;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resolvers\IntegrationAccountResolver;
use Domain\Integrations\Support\GithubRepositoryReader;
use Domain\Integrations\Tests\Fixtures\IntegrationFixtureBuilder;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Entries\RouteEntryTestCase;
use Tests\Support\Files\UsesTemporaryRootFolders;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'integrations.github-handover')]
final class HandOverGithubLoginControllerGithubHandoverPostTest extends RouteEntryTestCase
{
    use UsesTemporaryRootFolders;

    private const string TOKEN = 'gho_clitoken';

    protected function setUp(): void
    {
        parent::setUp();

        $this->useTemporaryFolderFor(RootFolder::IntegrationCredentials);
    }

    public function test_the_handed_over_login_connects_the_handovers_owner(): void
    {
        $journal = $this->journal->owner();
        $journal->fixtures(IntegrationFixtureBuilder::class)->githubHandover('Owner');
        $this->githubResponds('user.json', 200);

        $this->handOver(IntegrationFixtureBuilder::HANDOVER_CODE)->assertOk();

        $account = $this->app->make(GithubRepositoryReader::class)->connectedAccountOf($journal->actorCalled('Owner'));
        $this->assertSame(['octo-owner', CredentialSource::CliHandover], [$account->login, $account->source]);
    }

    public function test_a_token_github_refuses_connects_nothing(): void
    {
        $journal = $this->journal->owner();
        $journal->fixtures(IntegrationFixtureBuilder::class)->githubHandover('Owner');
        $this->githubResponds('user-refused.json', 401);

        $this->handOver(IntegrationFixtureBuilder::HANDOVER_CODE)->assertUnprocessable();

        $this->assertNull(IntegrationAccountResolver::githubFor($journal->actorCalled('Owner'))->optional()->resolve()->getOrElse(null));
    }

    public function test_a_code_no_handover_waits_on_is_refused_before_github_is_requested(): void
    {
        $this->journal->owner();
        Http::fake();

        $response = $this->handOver(IntegrationFixtureBuilder::HANDOVER_CODE)->assertUnauthorized();

        $this->assertSame(GithubHandoverRefused::codeUnknown()->getMessage(), $response->getContent());
        Http::assertNothingSent();
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(IntegrationsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->fixtures(IntegrationFixtureBuilder::class)->githubHandover('Owner');
        $this->githubResponds('user.json', 200);

        return RouteCall::as(Caller::Public)
            ->headers(['Authorization' => 'Bearer '.IntegrationFixtureBuilder::HANDOVER_CODE])
            ->payload(['token' => self::TOKEN])
            ->expects(HandOverGithubLoginCommand::class)
            ->reply(HandOverGithubLoginCommand::class, RecordIdentity::read(new IntegrationAccount()->getMorphClass(), '01m8xmc94dngz5f91jwfys3r3n'));
    }

    private function handOver(string $code): TestResponse
    {
        $headers = ['Authorization' => "Bearer {$code}", 'Accept' => 'application/json'];

        return $this->post(route('integrations.github-handover'), ['token' => self::TOKEN], $headers);
    }

    private function githubResponds(string $recording, int $status): void
    {
        $response = (string) file_get_contents(dirname(__DIR__)."/Fixtures/Github/{$recording}");

        Http::fake(['api.github.com/*' => Http::response($response, $status, ['Content-Type' => 'application/json'])]);
    }
}
