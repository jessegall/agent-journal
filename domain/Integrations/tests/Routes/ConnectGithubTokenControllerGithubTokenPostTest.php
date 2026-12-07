<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Routes;

use App\Support\Data\RecordIdentity;
use App\Support\Files\Enums\RootFolder;
use Domain\Integrations\Commands\ConnectGithubAccount\ConnectGithubAccountCommand;
use Domain\Integrations\IntegrationsDomain;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resolvers\IntegrationAccountResolver;
use Domain\Integrations\Support\GithubRepositoryReader;
use Illuminate\Support\Facades\Http;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Files\UsesTemporaryRootFolders;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner pastes a GitHub token: GitHub's answer, played from a real recording, decides whether it connects.
 */
#[TestsRoute('POST', 'integrations.github-token')]
final class ConnectGithubTokenControllerGithubTokenPostTest extends GuardedRouteEntryTestCase
{
    use UsesTemporaryRootFolders;

    private const string TOKEN = 'gho_pastedtoken';

    protected function setUp(): void
    {
        parent::setUp();

        $this->useTemporaryFolderFor(RootFolder::IntegrationCredentials);
    }

    public function test_a_token_github_confirms_connects_as_its_login_and_is_kept_only_sealed(): void
    {
        $journal = $this->journal->owner();
        $this->githubResponds('user.json', 200);

        $this->actingAs($journal->ownerUser())->post(route('integrations.github-token'), ['token' => self::TOKEN])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $account = $this->app->make(GithubRepositoryReader::class)->connectedAccountOf($journal->actorCalled('Owner'));
        $this->assertSame(['octo-owner', '4242424'], [$account->login, $account->remote_id]);
        $this->assertDatabaseMissing('integration_accounts', ['credential_ref' => self::TOKEN]);
    }

    public function test_a_token_github_refuses_comes_back_as_the_fields_error_and_connects_nothing(): void
    {
        $journal = $this->journal->owner();
        $this->githubResponds('user-refused.json', 401);

        $this->actingAs($journal->ownerUser())->post(route('integrations.github-token'), ['token' => self::TOKEN])
            ->assertSessionHasErrors('token');

        $this->assertNull(IntegrationAccountResolver::githubFor($journal->actorCalled('Owner'))->optional()->resolve()->getOrElse(null));
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(IntegrationsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');
        $this->githubResponds('user.json', 200);

        return RouteCall::as(Caller::User)
            ->payload(['token' => self::TOKEN])
            ->expects(ConnectGithubAccountCommand::class)
            ->reply(ConnectGithubAccountCommand::class, RecordIdentity::read(new IntegrationAccount()->getMorphClass(), '01m8xmc94dngz5f91jwfys3r3n'))
            ->hiddenFrom('Member');
    }

    private function githubResponds(string $recording, int $status): void
    {
        $response = (string) file_get_contents(dirname(__DIR__)."/Fixtures/Github/{$recording}");

        Http::fake(['api.github.com/*' => Http::response($response, $status, ['Content-Type' => 'application/json'])]);
    }
}
