<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Machinery;

use App\Deprecated\Projects\Data\RepositoryData;
use App\Deprecated\Projects\Data\RepositoryPageData;
use App\Deprecated\Projects\Data\RepositoryPageInput;
use App\Deprecated\Setups\Commands\ChooseSetupRepository\ChooseSetupRepositoryCommand;
use Domain\Integrations\Jobs\CloneGithubRepository;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Support\GithubRepositoryAccountSource;
use Domain\Integrations\Tests\Fixtures\IntegrationFixtureBuilder;
use Domain\Integrations\Tests\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;

#[TestsMachinery(GithubRepositoryAccountSource::class)]
final class GithubRepositoryAccountSourceTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_repository_picked_on_the_setup_is_cloned_and_the_run_moves_on(): void
    {
        Queue::fake();
        $run = $this->journal->welcomeRunAtRepository();
        $this->journal->fixtures(IntegrationFixtureBuilder::class)->githubAccount('Owner');

        $this->journal->asOwner(
            new ChooseSetupRepositoryCommand($run->id, revision: 3, repositoryId: '9000', fullName: 'octo-owner/shop'),
        );

        $import = GithubImport::query()->acrossActors()->sole();
        $this->assertSame(['projects-connected', 4], [$run->refresh()->step_key, $run->revision]);
        $this->assertSame('octo-owner/shop', $import->full_name);
        Queue::assertPushed(CloneGithubRepository::class);
    }

    public function test_the_unsearched_list_is_githubs_page_with_more_when_github_has_one(): void
    {
        $this->journal->owner()->fixtures(IntegrationFixtureBuilder::class)->githubAccount('Owner');
        $this->githubListsPages(['repositories.json', 'repositories.json']);

        $page = $this->read(1, '');

        $actual = $this->namesOf($page->repositories);
        $this->assertSame(
            ['octo-owner/shop', 'octo-owner/notes', 'octo-org/handbook'],
            $actual,
        );
        $this->assertTrue($page->hasNextPage);
    }

    public function test_a_search_reads_githubs_pages_until_they_end_and_keeps_the_names_that_hold_the_words(): void
    {
        $this->journal->owner()->fixtures(IntegrationFixtureBuilder::class)->githubAccount('Owner');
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
        $owner = $this->journal->actorCalled('Owner');
        $input = RepositoryPageInput::validateAndCreate(['page' => $page, 'words' => $words]);

        return $this->app->make(GithubRepositoryAccountSource::class)->githubRepositories($owner, $input);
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
