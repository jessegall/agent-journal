<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support\GithubApi;

use Domain\Integrations\Commands\SetChatAccount\SetChatAccountCommand;
use Domain\Integrations\Data\SetChatAccountData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Jobs\RequestRefusedRepository;
use Domain\Integrations\Support\GithubApi\ListedRepositoryRelay;
use Domain\Integrations\Tests\Support\CallsGithubApi;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ListedRepositoryRelay::class)]
final class ListedRepositoryRelayTest extends EngineTestCase
{
    use CallsGithubApi;

    private const string API = 'api.github.com';

    private const string SECOND_TOKEN = 'a-second-fake-token';

    private const string SITE = self::API.'/repos/acme/site';

    protected function setUp(): void
    {
        parent::setUp();

        $this->startListedTurn([
            self::SITE.'/issues/10' => Http::response(
                ['message' => 'Not Found', 'documentation_url' => 'x', 'status' => '404'],
                404,
                ['X-OAuth-Scopes' => 'repo'],
            ),
            self::SITE.'/issues/7/comments' => Http::response(['id' => 3], 201),
            self::SITE.'/issues/8' => Http::response('', 301, [
                'Location' => 'https://api.github.com/repositories/2/issues/3',
            ]),
            self::SITE.'/issues/9' => Http::response('', 301, [
                'Location' => 'https://api.github.com/repositories/1/issues/9',
            ]),
            self::SITE.'/issues*' => Http::response([['number' => 7]], 200, [
                'X-RateLimit-Used' => '20',
                'Link' => '<https://api.github.com/repositories/1/issues?page=2>; rel="next"',
            ]),
            self::SITE.'/actions/runs/5/logs' => Http::response('', 302, [
                'Location' => 'https://files.example/log.zip',
            ]),
            self::SITE => static fn (Request $sent) => $sent->hasHeader('Authorization', 'Bearer '.self::SECOND_TOKEN)
                ? Http::response(['message' => 'Not Found'], 404)
                : Http::response([
                    'id' => 1,
                    'full_name' => 'acme/site',
                ]),
            self::API.'/repositories/*' => Http::response(['number' => 4]),
            self::API.'/search/issues*' => Http::response(['total_count' => 0]),
            'uploads.github.com/*' => Http::response(['id' => 3], 201),
            'files.example/*' => Http::response('the-log'),
        ]);
    }

    public function test_a_repository_of_the_list_is_read_and_its_next_page_keeps_its_name(): void
    {
        $this->githubRequest('GET', self::SITE.'/issues?state=open')
            ->assertOk()
            ->assertHeader('Link', '<https://api.github.com/repos/acme/site/issues?page=2>; rel="next"');

        $this->assertSame(['GET https://'.self::SITE.'/issues?state=open'], $this->requestsWithKey());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function addressesPastTheList(): array
    {
        return [
            'another repository' => ['repos/acme/other/issues'],
            'a number an agent typed' => ['repositories/1/issues'],
            'the timeline of an issue' => ['repos/acme/site/issues/7/timeline'],
            'the events of an issue' => ['repos/acme/site/issues/7/events'],
            'the forks' => ['repos/acme/site/forks'],
            'the pull requests of a commit' => ['repos/acme/site/commits/feature/pulls'],
            'a value nobody knows' => ['repos/acme/site/issues?repository=acme/other'],
            'a comparison with a fork' => ['repos/acme/site/compare/main...other:main'],
            'the repositories of the login' => ['user/repos'],
            'the repositories of an organisation' => ['orgs/acme/repos'],
            'the notifications' => ['notifications'],
            'a search for repositories' => ['search/repositories?q=repo:acme/site'],
            'a search everywhere' => ['search/issues?q=crash'],
            'a search in another repository' => ['search/issues?q=repo:acme/other+crash'],
            'a search in both' => ['search/issues?q=repo:acme/site+repo:acme/other'],
            'a search with a way out' => ['search/issues?q=repo:acme/site+OR+crash'],
            'a search under a name PHP reads as another' => ['search/issues?q=crash&%20q=repo:acme/site'],
            'a search behind another mark' => ['search/issues?q=repo:acme/site&sort=a;q=crash'],
            'a search given twice' => ['search/issues?q=repo:acme/site&q=repo:acme/site'],
        ];
    }

    #[DataProvider('addressesPastTheList')]
    public function test_what_reaches_past_the_list_is_refused_before_a_key_is_used(string $address): void
    {
        $this->githubRequest('GET', self::API."/{$address}")->assertForbidden();

        $this->assertSame([], $this->requestsWithKey());
    }

    public function test_a_refused_repository_is_asked_of_its_user_and_the_refusal_never_says_whether_it_is_there(): void
    {
        $refusal = fn (string $repository): string => str_replace(
            $repository,
            'the repository',
            $this->githubRequest('GET', self::API."/repos/{$repository}/issues")->json('message'),
        );

        $this->assertSame($refusal('acme/other'), $refusal('nobody/nothing'));

        Bus::assertDispatched(static fn (RequestRefusedRepository $job): bool => $job->repository === 'acme/other');
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function changesPastTheList(): array
    {
        return [
            'another repository' => ['repos/acme/other/issues', '{"title":"a"}'],
            'a branch of somebody else' => ['repos/acme/site/pulls', '{"head":"bob:main","base":"main"}'],
            'a branch of somebody else in the address' => ['repos/acme/site/pulls?head=bob:main', '{"base":"main"}'],
            'a branch under a name PHP reads as another' => [
                'repos/acme/site/pulls?head=bob:main&%20head=main',
                '{"base":"main"}',
            ],
            'a branch given in both' => ['repos/acme/site/pulls?head=bob:main', '{"head":"main"}'],
            'a repository beside the branch' => ['repos/acme/site/pulls', '{"head":"main","head_repo":"other"}'],
            'work for Copilot elsewhere' => [
                'repos/acme/site/issues',
                '{"title":"a","agent_assignment":{"target_repo":"acme/other"}}',
            ],
            'an issue below another one' => ['repos/acme/site/issues/7/sub_issues', '{"sub_issue_id":9}'],
            'the changes of the first repository' => ['repos/acme/site/merge-upstream', '{"branch":"main"}'],
            'a body that is no record' => ['repos/acme/site/pulls', 'head=bob:main'],
        ];
    }

    #[DataProvider('changesPastTheList')]
    public function test_a_change_that_reaches_past_the_list_is_refused_before_a_key_is_used(
        string $address,
        string $body,
    ): void {
        $this->githubRequest('POST', self::API."/{$address}", $body)->assertForbidden();

        $this->assertSame([], $this->requestsWithKey());
    }

    public function test_a_change_goes_on_in_words_of_the_journal(): void
    {
        $this->githubRequest('POST', self::SITE.'/issues/7/comments', '{"body": "a", "body": "b/c"}', [
            'HTTP_ACCEPT' => 'application/vnd.github.full+json',
            'HTTP_CONTENT_ENCODING' => 'gzip',
        ])->assertCreated();

        Http::assertSent(static fn (Request $sent): bool => $sent->body() === '{"body":"b/c"}'
            && $sent->header('Accept') === ['application/vnd.github+json']
            && $sent->header('Content-Type') === ['application/json']
            && ! $sent->hasHeader('Content-Encoding'));
    }

    public function test_a_response_holds_no_key_and_of_another_repository_only_where_it_is(): void
    {
        $other = ['full_name' => 'partner/site', 'description' => 'Secret', 'temp_clone_token' => 'key'];

        $this->fakeResponse(self::SITE.'/pulls/7', [
            'number' => 7,
            'temp_clone_token' => 'key',
            'head' => ['ref' => 'main', 'repo' => $other],
            'new_field' => ['title' => 'Secret'],
        ]);

        $this->githubRequest('GET', self::SITE.'/pulls/7')->assertOk()->assertExactJson([
            'number' => 7,
            'head' => ['ref' => 'main', 'repo' => ['full_name' => 'partner/site']],
        ]);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function addressesReadTwice(): array
    {
        return [
            'a release that is the repository' => ['PATCH', 'repos/acme/site%2Freleases%2F1'],
            'a branch that is the repository' => ['DELETE', 'repos/acme/site%2Fgit%2Frefs%2Fheads%2Fmain'],
            'a branch that is its protection' => [
                'DELETE',
                'repos/acme/site%2Fgit%2Frefs%2Fheads%2Fx/branches/main/protection',
            ],
            'a tag that is the parent of an issue' => ['GET', 'repos%2Facme%2Fsite/releases/tags/issues/7/parent'],
            'a tag that is the pull requests of a commit' => [
                'GET',
                'repos%2Facme%2Fsite/releases/tags/commits/main/pulls',
            ],
        ];
    }

    #[DataProvider('addressesReadTwice')]
    public function test_an_address_is_judged_as_it_is_sent(string $method, string $address): void
    {
        $this->githubRequest($method, self::API."/{$address}", $method === 'GET' ? '' : '{}')->assertForbidden();

        $this->assertSame([], $this->requestsWithKey());
    }

    public function test_a_name_that_is_a_number_is_refused_as_any_other(): void
    {
        $this->githubRequest('GET', self::SITE.'/issues?0=x')->assertForbidden();
        $this->githubRequest('GET', self::API.'/search/issues?q=repo:acme/site&0=x')->assertForbidden();
        $this->githubRequest('POST', self::SITE.'/issues/7/comments', '{"0":1}')->assertForbidden();

        $this->assertNotContains('GET https://'.self::SITE.'/issues?0=x', $this->requestsWithKey());
    }

    #[TestWith(['PATCH', 'labels/kind%2Fbug'])]
    #[TestWith(['DELETE', 'git/refs/heads%2Ffeature'])]
    #[TestWith(['DELETE', 'git/refs/heads/feature/one'])]
    public function test_a_slash_in_a_name_goes_on_as_it_was_written(string $method, string $path): void
    {
        $this->fakeResponse(self::SITE."/{$path}", []);
        $this->githubRequest($method, self::SITE."/{$path}", '{}')->assertOk();

        $this->assertSame(["{$method} https://".self::SITE."/{$path}"], $this->requestsWithKey());
    }

    public function test_an_issue_that_moved_answers_as_one_that_is_not_there(): void
    {
        $moved = $this->githubRequest('GET', self::SITE.'/issues/8')->assertNotFound();
        $missing = $this->githubRequest('GET', self::SITE.'/issues/10')->assertNotFound();

        $this->assertSame($missing->getContent(), $moved->getContent());

        foreach ([$missing, $moved] as $response) {
            $response->headers->remove('Date');
            $response->headers->remove('X-RateLimit-Remaining');
        }

        $this->assertEquals($missing->headers->all(), $moved->headers->all());
        $this->assertNotContains('GET https://api.github.com/repositories/2/issues/3', $this->requestsWithKey());

        $this->githubRequest('GET', self::SITE.'/issues/9')->assertOk()->assertExactJson(['number' => 4]);
    }

    public function test_the_counts_of_the_login_are_the_same_whatever_was_requested(): void
    {
        $counts = fn (): array => $this->githubRequest('GET', self::API.'/rate_limit')->assertOk()->json('resources.core');

        $before = $counts();

        $this->githubRequest('GET', self::SITE.'/issues')->assertOk()->assertHeaderMissing('X-RateLimit-Used');

        $this->assertSame([5000, 0], [$before['remaining'], $before['used']]);
        $this->assertSame($before['remaining'], $counts()['remaining']);
        $this->assertCount(1, $this->requestsWithKey());
    }

    public function test_a_search_shows_nothing_of_another_repository_whatever_github_made_of_the_words(): void
    {
        $result = static fn (string $name): array => [
            'title' => 'Crash',
            'repository_url' => "https://api.github.com/repos/{$name}",
        ];

        $this->fakeResponse(self::API.'/search/issues*', ['items' => [$result('acme/site')]]);
        $this->githubRequest('GET', self::API.'/search/issues?q=repo:acme/site')->assertOk();

        $this->fakeResponse(self::API.'/search/issues*', ['items' => [$result('acme/site'), $result('acme/other')]]);
        $this->githubRequest('GET', self::API.'/search/issues?q=repo:acme/site')->assertForbidden();
    }

    public function test_a_page_without_results_does_not_say_how_many_there_are(): void
    {
        $this->fakeResponse(self::API.'/search/issues*', ['total_count' => 12, 'items' => []]);

        $this->githubRequest('GET', self::API.'/search/issues?q=repo:acme/site&page=9')
            ->assertOk()
            ->assertExactJson(['items' => []]);
    }

    public function test_a_log_is_read_where_github_keeps_it_without_the_key(): void
    {
        $response = $this->githubRequest('GET', self::SITE.'/actions/runs/5/logs')->assertOk();

        $this->assertSame('the-log', $response->streamedContent());
        $this->assertSame(['GET https://'.self::SITE.'/actions/runs/5/logs'], $this->requestsWithKey());
    }

    public function test_a_file_of_a_release_goes_to_a_repository_of_the_list(): void
    {
        $this->githubRequest('POST', 'uploads.github.com/repos/acme/site/releases/9/assets?name=a.zip', 'the-file')
            ->assertCreated();

        $this->githubRequest('POST', 'uploads.github.com/repos/acme/other/releases/9/assets?name=a.zip', 'the-file')
            ->assertForbidden();
    }

    public function test_a_search_in_a_repository_of_the_list_and_what_is_about_none_pass(): void
    {
        $this->githubRequest('GET', self::API.'/search/issues?q=%28+crash+%29+repo%3Aacme%2Fsite+type%3Aissue')->assertOk();
        $this->githubRequest('GET', self::API.'/user')->assertOk()->assertExactJson([
            'id' => 4242,
            'login' => self::FAKE_LOGIN,
        ]);
    }

    public function test_of_two_accounts_the_one_that_reaches_the_repository_is_used(): void
    {
        $newest = $this->namedAccount($this->ada, 'Second', self::SECOND_TOKEN);
        $data = SetChatAccountData::new($this->chatId, ChatAccountAccess::Chosen);

        $this->asActor($this->ada, fn () => $this->dispatch(new SetChatAccountCommand($newest->id, $data)));

        $this->githubRequest('GET', self::SITE.'/issues')->assertOk();

        Http::assertSent(static fn (Request $sent): bool => str_ends_with($sent->url(), '/issues')
            && $sent->hasHeader('Authorization', 'Bearer '.self::FAKE_TOKEN));
    }
}
