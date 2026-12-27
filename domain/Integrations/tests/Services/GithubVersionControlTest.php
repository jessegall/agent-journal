<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Services;

use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Enums\RepositoryRights;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Services\GithubVersionControl;
use Domain\Integrations\Support\GitLoginReader;
use Domain\Integrations\Support\UserAccess;
use Domain\Integrations\Support\VersionControlFinder;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Integrations\Tests\Support\SeedsServices;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GithubVersionControl::class)]
final class GithubVersionControlTest extends EngineTestCase
{
    use SeedsIntegrations;
    use SeedsServices;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeSecrets();
    }

    public function test_an_account_of_github_signs_in_with_its_token_and_reads_what_it_may_do(): void
    {
        $this->setUpSeedsIntegrations();
        $this->fakeGithub();

        $user = $this->actor();
        $account = IntegrationAccount::query()->findOrFail($this->connectedAccount($user)->id);
        $permit = $this->app->make(UserAccess::class)->permitFor($user, $account);
        $service = $this->app->make(VersionControlFinder::class)->get($account->provider);

        $this->assertInstanceOf(GithubVersionControl::class, $service);
        $this->assertSame(
            'x-access-token',
            $this->app->make(GitLoginReader::class)->loginAt('github.com', $permit)->username,
        );

        $readable = RepositoryAddress::on('github.com', self::READABLE_REPOSITORY)->get();
        $secret = RepositoryAddress::on('github.com', 'acme/secret')->get();

        $this->assertInstanceOf(RepositoryRights::class, $service->rightsOf($permit, $readable)->get());
        $this->assertTrue($service->rightsOf($permit, $secret)->isEmpty());
    }

    #[TestWith(['github_pat_a-fake-one', true])]
    #[TestWith(['ghp_a-fake-one', false])]
    public function test_a_key_its_user_limited_at_github_is_known_with_its_end(string $key, bool $isLimited): void
    {
        $this->setUpSeedsIntegrations();

        Http::fake(['api.github.com/user' => Http::response(
            ['id' => 4242],
            headers: ['GitHub-Authentication-Token-Expiration' => '2027-03-12 08:00:00 UTC'],
        )]);

        $details = $this->app->make(GithubVersionControl::class)->detailsOf('api.github.com', $key);

        $this->assertSame($isLimited, $details->scope->isDefined());
        $this->assertSame('2027-03-12', $details->endsOn->get()->toDateString());
    }

    public function test_an_account_of_a_service_without_repositories_is_refused(): void
    {
        $this->setUpSeedsServices();

        $account = $this->weatherAccount($this->actor());

        $this->expectException(IntegrationAccountRefused::class);

        $this->app->make(VersionControlFinder::class)->get($account->provider);
    }
}
