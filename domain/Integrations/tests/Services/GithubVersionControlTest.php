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
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(GithubVersionControl::class)]
final class GithubVersionControlTest extends EngineTestCase
{
    use SeedsIntegrations;
    use SeedsServices;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeSecrets();
        $this->fakeGithub();
    }

    public function test_an_account_of_github_signs_in_with_its_token_and_reads_what_it_may_do(): void
    {
        $this->setUpSeedsIntegrations();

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

    public function test_an_account_of_a_service_without_repositories_is_refused(): void
    {
        $this->setUpSeedsServices();

        $account = $this->weatherAccount($this->actor());

        $this->expectException(IntegrationAccountRefused::class);

        $this->app->make(VersionControlFinder::class)->get($account->provider);
    }
}
