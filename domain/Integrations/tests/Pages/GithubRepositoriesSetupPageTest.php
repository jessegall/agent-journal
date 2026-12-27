<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Enums\Icon;
use Domain\Integrations\Http\Pages\Setups\GithubRepositoriesSetupPage;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GithubRepositoriesSetupPage::class)]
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

        $this->withSession(['setup.github' => [
            'accountId' => $account->id,
            'importId' => null,
        ]])
            ->get(route('setup.connect.github.repositories'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('setups/GithubRepositories')
                ->where('layout.line', str_ends_with(?, self::FAKE_LOGIN))
                ->missing('listing')
                ->reloadOnly('listing', fn (AssertableInertia $reload) => $reload
                    ->where('listing.repositories.0.fullName', self::READABLE_REPOSITORY)
                    ->where('listing.repositories.1.line', str_starts_with(?, 'Private'))
                    ->where('listing.repositories.0.icon', Icon::Github->value)
                    ->where('listing.repositories.1.icon', Icon::Lock->value)
                    ->where('listing.failure', null)));
    }

    public function test_typing_in_the_search_requests_the_repositories_of_the_account_once_a_minute(): void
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

        $this->withSession(['setup.github' => [
            'accountId' => $account->id,
            'importId' => null,
        ]]);

        $this->assertSame(2, $this->countFoundFor(''));
        $this->assertSame(1, $this->countFoundFor('private'));
        $this->assertSame(0, $this->countFoundFor('nothing like it'));
        $this->assertSame(1, self::countListings());

        $this->travel(61)->seconds();

        $this->assertSame(2, $this->countFoundFor(''));
        $this->assertSame(2, self::countListings());
    }

    /**
     * How many repositories the picker shows for the words.
     */
    private function countFoundFor(string $words): int
    {
        $found = 0;

        $this->get(route('setup.connect.github.repositories', ['words' => $words]))->assertInertia(
            function (AssertableInertia $page) use (&$found): void {
                $page->reloadOnly('listing', static function (AssertableInertia $reload) use (&$found): void {
                    $found = count($reload->toArray()['props']['listing']['repositories']);
                });
            },
        );

        return $found;
    }

    /**
     * How often GitHub was asked for the repositories.
     */
    private static function countListings(): int
    {
        return Http::recorded(
            static fn (Request $request): bool => str_contains($request->url(), '/user/repos'),
        )->count();
    }
}
