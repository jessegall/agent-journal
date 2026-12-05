<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Reads;

use App\Http\Loaders\Projects\GithubRepositoriesLoader;
use App\Projects\Data\RepositoryData;
use App\Projects\Data\RepositoryPageData;
use App\Projects\Data\RepositoryPageInput;
use Domain\Integrations\Tests\Fixtures\IntegrationFixtures;
use Domain\Integrations\Tests\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\Entries\Attributes\TestsRead;
use Tests\Support\RefreshHookDatabase;

#[TestsRead(GithubRepositoriesLoader::class)]
final class GithubRepositoriesLoaderTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_without_a_connected_account_there_is_no_repository_and_github_is_not_requested(): void
    {
        $this->journal->owner()->actAs('Owner');
        Http::fake();

        $page = $this->read(1, '');

        $this->assertSame([], $page->repositories);
        Http::assertNothingSent();
    }

    public function test_the_unsearched_list_is_githubs_page_with_more_when_github_has_one(): void
    {
        $this->journal->owner()->fixtures(IntegrationFixtures::class)->githubAccount('Owner');
        $this->journal->actAs('Owner');
        $this->githubListsPages(['repositories.json', 'repositories.json']);

        $page = $this->read(1, '');

        $this->assertSame(['octo-owner/shop', 'octo-owner/notes', 'octo-org/handbook'], $this->namesOf($page->repositories));
        $this->assertTrue($page->hasNextPage);
    }

    public function test_a_search_reads_githubs_pages_until_they_end_and_keeps_the_names_that_hold_the_words(): void
    {
        $this->journal->owner()->fixtures(IntegrationFixtures::class)->githubAccount('Owner');
        $this->journal->actAs('Owner');
        $this->githubListsPages(['repositories.json', 'repositories.json']);

        $page = $this->read(1, 'HANDBOOK');

        $this->assertSame(['octo-org/handbook', 'octo-org/handbook'], $this->namesOf($page->repositories));
        $this->assertFalse($page->hasNextPage);
        $this->assertCount(2, Http::recorded(self::isGithubRead(...)));
    }

    private static function isGithubRead(Request $sent): bool
    {
        return str_starts_with($sent->url(), 'https://api.github.com/');
    }

    private function read(int $page, string $words): RepositoryPageData
    {
        $loader = $this->app->make(GithubRepositoriesLoader::class);

        return $loader(RepositoryPageInput::validateAndCreate(['page' => $page, 'words' => $words]));
    }

    /**
     * GitHub's answers to the list of repositories, one recording a page; every page but the last names a next one.
     *
     * @param  list<string>  $recordings
     */
    private function githubListsPages(array $recordings): void
    {
        $sequence = Http::sequence();
        $last = count($recordings) - 1;

        foreach ($recordings as $index => $recording) {
            $body = (string) file_get_contents(dirname(__DIR__)."/Fixtures/Github/{$recording}");
            $next = $index < $last ? ['Link' => '<https://api.github.com/user/repos?page=2>; rel="next"'] : [];
            $sequence->push($body, 200, ['Content-Type' => 'application/json', ...$next]);
        }

        Http::fake(['api.github.com/user/repos*' => $sequence]);
    }

    /**
     * @param  list<RepositoryData>  $repositories
     * @return list<string>
     */
    private function namesOf(array $repositories): array
    {
        return array_map(fn (RepositoryData $repository) => $repository->fullName, $repositories);
    }
}
