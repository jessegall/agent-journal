<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Enums\Icon;
use Domain\Integrations\Http\Pages\Setups\GithubRepositoriesSetupPage;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;

#[PageTest(GithubRepositoriesSetupPage::class)]
final class GithubRepositoriesSetupPageTest extends EngineTestCase
{
    use SeedsIntegrations;

    private const string PRIVATE_REPOSITORY = 'octo-test/private-notes';

    public function test_the_account_reads_its_repositories_after_the_page_shows(): void
    {
        $this->fakeSecrets();

        Http::fake(['api.github.com/user/repos*' => Http::response([
            [
                'full_name' => self::READABLE_REPOSITORY,
                'private' => false,
                'updated_at' => '2026-12-11T10:00:00Z',
            ],
            [
                'full_name' => self::PRIVATE_REPOSITORY,
                'private' => true,
                'updated_at' => '2026-12-09T10:00:00Z',
            ],
        ])]);

        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());

        $this->withSession(['setup.github' => ['accountId' => $account->id, 'importId' => null]])
            ->get(route('setup.connect.github.repositories'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('setups/GithubRepositories')
                ->where('layout.line', fn (string $line): bool => str_ends_with($line, self::FAKE_LOGIN))
                ->missing('listing')
                ->loadDeferredProps(fn (AssertableInertia $deferred) => $deferred
                    ->where('listing.repositories.0.fullName', self::READABLE_REPOSITORY)
                    ->where('listing.repositories.1.line', fn (string $line): bool => str_starts_with($line, 'Private'))
                    ->where('listing.repositories.0.icon', Icon::Github->value)
                    ->where('listing.repositories.1.icon', Icon::Lock->value)
                    ->where('listing.failure', null)));
    }
}
