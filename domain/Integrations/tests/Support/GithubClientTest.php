<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use Domain\Integrations\Exceptions\RepositoryImportRefused;
use Domain\Integrations\Support\GithubClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GithubClient::class)]
final class GithubClientTest extends EngineTestCase
{
    use PlaysLimitedToken;
    use SeedsIntegrations;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpSeedsIntegrations();
    }

    public function test_a_limited_token_lists_only_the_repositories_it_was_given(): void
    {
        $this->fakeLimitedRepositories();

        $this->assertSame([self::GIVEN_PRIVATE, self::GIVEN_PUBLIC], $this->namesFor(self::LIMITED_TOKEN));

        // The list, and one question for each public repository its user may push to.
        Http::assertSentCount(3);
        Http::assertNotSent(static fn (Request $request): bool => $request->method() !== 'GET'
            || str_contains($request->url(), self::SOMEBODY_ELSES));
    }

    #[TestWith(['ghp_a-fake-one'])]
    #[TestWith(['gho_a-fake-one'])]
    public function test_a_classic_token_and_an_app_sign_in_list_all_they_read(string $token): void
    {
        $this->fakeLimitedRepositories();

        $this->assertCount(4, $this->namesFor($token));

        Http::assertSentCount(1);
    }

    public function test_a_limited_token_that_was_given_nothing_says_how_to_give_it_more(): void
    {
        Http::fake([
            'api.github.com/user/repos*' => Http::response([self::listedRepository(self::NOT_GIVEN)]),
            'api.github.com/repos/*/collaborators*' => Http::response([], 403),
        ]);

        $this->expectExceptionObject(RepositoryImportRefused::noneGiven());

        $this->namesFor(self::LIMITED_TOKEN);
    }

    public function test_no_more_than_a_hundred_public_repositories_are_asked_about(): void
    {
        $listed = array_map(
            static fn (int $number): array => self::listedRepository("octo-test/open-{$number}"),
            range(1, 99),
        );

        Http::fake([
            'api.github.com/user/repos*' => Http::sequence()
                ->push([...$listed, self::listedRepository(self::GIVEN_PRIVATE, isPrivate: true)])
                ->push([self::listedRepository('octo-test/open-100'), self::listedRepository('octo-test/open-101')]),
            'api.github.com/repos/*/collaborators*' => Http::response([]),
        ]);

        $names = $this->namesFor(self::LIMITED_TOKEN);

        $this->assertContains('octo-test/open-100', $names);
        $this->assertNotContains('octo-test/open-101', $names);

        // Two pages of the list and a hundred questions.
        Http::assertSentCount(102);
    }

    /**
     * @return list<string>
     */
    private function namesFor(string $token): array
    {
        return array_column($this->app->make(GithubClient::class)->repositoriesOf($token), 'full_name');
    }
}
