<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Http\Contracts\DnsHostResolver;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\AddRunSubjects\AddRunSubjectsCommand;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Segments\ShellSegmentCache;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Commands\AddChatRepository\AddChatRepositoryCommand;
use Domain\Integrations\Commands\SetChatAccount\SetChatAccountCommand;
use Domain\Integrations\Data\AddChatRepositoryData;
use Domain\Integrations\Data\SetChatAccountData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Http\Controllers\RelayGithubApiController;
use Domain\Integrations\Support\ServiceSwitchReader;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\NamedHostResolver;

#[TestSubject(RelayGithubApiController::class)]
final class RelayGithubApiControllerTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsIntegrations;

    private const string TOKEN = 'a-run-token-of-forty-characters-for-the-test';

    private const string PROCESS_TOKEN = 'a-process-token';

    private const string ISSUES = 'api.github.com/repos/octo-test/hello/issues';

    private Actor $owner;

    private Actor $agent;

    private string $accountId = '';

    private string $chatId = '';

    private DriverRunResource $run;

    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake();
        $this->fakeSecrets();

        Http::fake([
            self::ISSUES.'*' => Http::response([['number' => 7]], 200, [
                'Link' => '<https://api.github.com/repositories/1/issues?page=2>; rel="next"',
                'Set-Cookie' => 'github-session',
            ]),
            'api.github.com/repos/octo-test/hello/actions/runs/5/logs' => Http::response('', 302, [
                'Location' => 'https://files.example/log.zip',
            ]),
            'api.github.com/repos/octo-test/expired/issues' => Http::response(['message' => 'Bad credentials'], 401),
            'api.github.com/graphql' => Http::response(['data' => []]),
            'https://api.github.com/' => Http::response(['current_user_url' => 'https://api.github.com/user']),
            'uploads.github.com/*' => Http::response(['id' => 3], 201),
            'files.example/*' => Http::response('the-log'),
        ]);

        $this->fakeGithub();

        $this->app->instance(DnsHostResolver::class, new NamedHostResolver([
            'api.github.com' => [self::GITHUB_ADDRESS],
            'files.example' => [self::GITHUB_ADDRESS],
        ]));

        $this->owner = $this->actor();
        $this->agent = $this->agentActor();
        $this->accountId = $this->connectedAccount($this->owner)->id;
        $this->chatId = $this->domain(InboxesApi::class)->createFor($this->owner, 'Work', [$this->owner, $this->agent])->id;

        $this->run = $this->startRun(self::TOKEN);
    }

    public function test_the_agent_reads_with_the_account_of_its_chat_and_never_sees_the_login(): void
    {
        $this->chooseAccount();

        $response = $this->githubRequest('GET', self::ISSUES.'?state=open&page=1');

        $response->assertOk()->assertHeader('Link')->assertHeaderMissing('Set-Cookie');

        $this->assertSame('[{"number":7}]', $response->streamedContent());
        $this->assertStringNotContainsString(self::FAKE_TOKEN, (string) $response->headers);

        Http::assertSent(static fn (Request $sent): bool => $sent->hasHeader('Authorization', 'Bearer '.self::FAKE_TOKEN)
            && $sent->hasHeader('Accept', 'application/vnd.github+json')
            && $sent->url() === 'https://'.self::ISSUES.'?page=1&state=open');
    }

    public function test_nothing_goes_out_with_a_key_while_github_is_off_for_the_whole_journal(): void
    {
        $this->chooseAccount();
        $this->dispatch(new UpdateSettingCommand(ServiceSwitchReader::GITHUB, false));

        $this->githubRequest('GET', self::ISSUES)->assertForbidden()->assertExactJson([
            'message' => __('integrations.account_refused.service_off', ['service' => 'GitHub']),
        ]);

        $this->assertNothingReached('/issues');
    }

    public function test_a_chat_with_one_user_works_with_their_account_for_its_repositories_without_a_choice(): void
    {
        $this->githubRequest('GET', self::ISSUES)->assertForbidden();

        $repository = AddChatRepositoryData::new($this->chatId, 'octo-test/hello', isWholeOwner: false);

        $this->asActor($this->owner, fn () => $this->dispatch(
            new AddChatRepositoryCommand($this->accountId, $repository),
        ));

        $this->githubRequest('GET', self::ISSUES)->assertOk();
    }

    public function test_a_shared_chat_without_a_choice_is_refused_with_where_its_owner_makes_one(): void
    {
        $this->domain(InboxesApi::class)->addMember($this->chatId, $this->newActor()->actorId());

        $this->githubRequest('GET', self::ISSUES)
            ->assertForbidden()
            ->assertExactJson(['message' => __('integrations.account_refused.not_chosen', ['service' => 'GitHub'])]);

        $this->assertNothingReached('/issues');
    }

    public function test_the_account_goes_with_its_owner_when_they_leave_the_chat(): void
    {
        $this->chooseAccount();

        $this->dispatch(new RemoveInboxMemberCommand($this->chatId, $this->owner->actorId()));

        $this->githubRequest('GET', self::ISSUES)->assertForbidden();

        $this->assertNothingReached('/issues');
    }

    public function test_a_turn_that_a_chat_with_somebody_else_reached_uses_the_account_once_that_chat_allows_it(): void
    {
        $this->chooseAccount();

        $inboxes = $this->domain(InboxesApi::class);
        $own = $inboxes->createFor($this->owner, 'Mine too', [$this->owner, $this->agent]);
        $everything = SetChatAccountData::new($own->id, ChatAccountAccess::All);
        $shared = $inboxes->createFor($this->owner, 'Shared', [$this->owner, $this->newActor(), $this->agent]);

        $this->dispatch(new SetChatAccountCommand($this->accountId, $everything));
        $this->dispatch(new AddRunSubjectsCommand($this->run->id, [InboxSubject::of($own->id)]));
        $this->githubRequest('GET', self::ISSUES)->assertOk();

        $this->dispatch(new AddRunSubjectsCommand($this->run->id, [InboxSubject::of($shared->id)]));

        $this->githubRequest('GET', self::ISSUES)
            ->assertForbidden()
            ->assertExactJson(['message' => __('integrations.prompts.github_api.held_back')]);

        $this->asActor($this->owner, fn () => $this->dispatch(
            new SetChatAccountCommand($this->accountId, SetChatAccountData::new($shared->id, ChatAccountAccess::All)),
        ));

        $this->githubRequest('GET', self::ISSUES)->assertOk();
    }

    #[TestWith(['PATCH', 'repos/octo-test/hello%2Freleases%2F1'])]
    #[TestWith(['DELETE', 'repos/octo-test/hello%2Fgit%2Frefs%2Fheads%2Fmain'])]
    #[TestWith(['DELETE', 'repos/octo-test/hello%2Fgit%2Frefs%2Fheads%2Fx/branches/main/protection'])]
    #[TestWith(['PUT', 'repos/octo-test/hello%2Fcollaborators/labels/ada'])]
    #[TestWith(['GET', 'repos/octo-test/hello/actions%2Fsecrets'])]
    public function test_a_chat_that_opens_every_repository_judges_an_address_as_it_is_sent(
        string $method,
        string $path,
    ): void {
        $this->chooseAccount();

        $this->githubRequest($method, "api.github.com/{$path}", $method === 'GET' ? '' : '{}')->assertForbidden();

        Http::assertNotSent(static fn (Request $sent): bool => str_contains($sent->url(), '/repos/'));
    }

    public function test_a_background_process_keeps_the_account_of_the_chat_it_was_started_in_after_the_turn(): void
    {
        $this->chooseAccount();

        $processId = $this->startProcess();

        $this->dispatch(new EndDriverRunCommand($this->run->id));

        $this->githubRequest('GET', self::ISSUES, token: self::PROCESS_TOKEN, name: $processId)->assertOk();
    }

    public function test_a_second_chat_that_reaches_the_turn_closes_its_processes_too_and_no_later_one(): void
    {
        $this->chooseAccount();

        $running = $this->startProcess();

        $this->githubRequest('GET', self::ISSUES, token: self::PROCESS_TOKEN, name: $running)->assertOk();

        $inboxes = $this->domain(InboxesApi::class);
        $shared = $inboxes->createFor($this->owner, 'Shared', [$this->owner, $this->newActor(), $this->agent]);

        $this->dispatch(new AddRunSubjectsCommand($this->run->id, [InboxSubject::of($shared->id)]));

        $startedAfter = $this->startProcess();

        $this->dispatch(new EndDriverRunCommand($this->run->id));

        foreach ([$running, $startedAfter] as $processId) {
            $this->githubRequest('GET', self::ISSUES, token: self::PROCESS_TOKEN, name: $processId)
                ->assertForbidden()
                ->assertExactJson(['message' => __('integrations.prompts.github_api.held_back')]);
        }

        $this->run = $this->startRun('the-token-of-the-next-turn');

        $ofNextTurn = $this->startProcess();

        $this->githubRequest('GET', self::ISSUES, token: self::PROCESS_TOKEN, name: $ofNextTurn)->assertOk();
    }

    public function test_an_issue_is_answered_and_what_nobody_undoes_never_reaches_github(): void
    {
        $this->chooseAccount();

        $this->githubRequest('POST', self::ISSUES.'/7/comments', '{"body":"Done"}')->assertOk();

        Http::assertSent(static fn (Request $sent): bool => $sent->method() === 'POST'
            && $sent->body() === '{"body":"Done"}');

        $this->githubRequest('DELETE', 'api.github.com/repos/octo-test/hello')
            ->assertForbidden()
            ->assertExactJson(['message' => __('integrations.prompts.github_api.refused', [
                'method' => 'DELETE',
                'path' => 'repos/octo-test/hello',
            ])]);

        Http::assertNotSent(static fn (Request $sent): bool => $sent->method() === 'DELETE');
    }

    public function test_a_graphql_request_goes_by_the_changes_it_names(): void
    {
        $this->chooseAccount();

        $allowed = json_encode([
            'query' => 'mutation { addComment(input: {body: "Done"}) { clientMutationId } }',
            'variables' => (object) [],
        ], JSON_THROW_ON_ERROR);

        $this->githubRequest('POST', 'api.github.com/graphql?query=mutation', $allowed)->assertOk();

        Http::assertSent(static fn (Request $sent): bool => $sent->body() === $allowed
            && $sent->url() === 'https://api.github.com/graphql');

        $refused = json_encode(['query' => 'mutation { deleteIssue(input: {}) { x } }'], JSON_THROW_ON_ERROR);

        $this->githubRequest('POST', 'api.github.com/graphql', $refused)
            ->assertForbidden()
            ->assertExactJson([
                'message' => __('integrations.prompts.github_api.mutation_refused', ['names' => 'deleteIssue']),
            ]);
    }

    public function test_a_graphql_request_has_the_length_of_what_is_sent(): void
    {
        $this->chooseAccount();

        $this->githubRequest('POST', 'api.github.com/graphql', '{"query":"query UserCurrent{viewer{login}}"}'."\n")
            ->assertOk();

        Http::assertSent(static fn (Request $sent): bool => str_ends_with($sent->url(), '/graphql')
            && $sent->header('Content-Length') === [(string) strlen($sent->body())]);
    }

    public function test_the_start_of_the_api_is_read_as_gh_does_to_look_at_its_login(): void
    {
        $this->chooseAccount();

        $this->githubRequest('GET', 'api.github.com/')->assertOk();

        Http::assertSent(static fn (Request $sent): bool => $sent->url() === 'https://api.github.com/');
    }

    public function test_a_log_github_keeps_elsewhere_is_read_there_without_the_login(): void
    {
        $this->chooseAccount();

        $response = $this->githubRequest('GET', 'api.github.com/repos/octo-test/hello/actions/runs/5/logs');

        $this->assertSame('the-log', $response->assertOk()->streamedContent());

        Http::assertSent(static fn (Request $sent): bool => $sent->url() === 'https://files.example/log.zip'
            && ! $sent->hasHeader('Authorization'));
    }

    public function test_a_file_of_a_release_is_sent_to_the_address_for_files(): void
    {
        $this->chooseAccount();

        $address = 'uploads.github.com/repos/octo-test/hello/releases/9/assets?name=journal.zip';

        $this->githubRequest('POST', $address, 'the-file')->assertCreated();

        Http::assertSent(static fn (Request $sent): bool => $sent->url() === "https://{$address}"
            && $sent->body() === 'the-file');
    }

    public function test_a_login_github_no_longer_takes_is_refused_by_its_name(): void
    {
        $this->chooseAccount();

        $this->githubRequest('GET', 'api.github.com/repos/octo-test/expired/issues')
            ->assertForbidden()
            ->assertExactJson([
                'message' => __('integrations.prompts.github_api.sign_in', ['name' => self::FAKE_LOGIN]),
            ]);
    }

    public function test_a_session_the_journal_does_not_know_reaches_nothing(): void
    {
        $this->chooseAccount();

        $this->githubRequest('GET', self::ISSUES, token: 'another-token')->assertForbidden();

        $this->assertNothingReached('/issues');
    }

    /**
     * Chooses the owner's account in the chat.
     */
    private function chooseAccount(): void
    {
        $this->dispatch(new SetChatAccountCommand($this->accountId, SetChatAccountData::new($this->chatId, ChatAccountAccess::All)));
    }

    /**
     * A turn of the agent in the chat, on the token.
     */
    private function startRun(string $token): DriverRunResource
    {
        return $this->dispatch(new CreateDriverRunCommand(
            $this->agent->actorId(),
            $this->chatId,
            DriverRun::hashOf($token),
            driver: StreamJsonDriver::class,
            workingFolder: None::create(),
        ));
    }

    /**
     * Starts a process of the agent in its run, and gives its id.
     */
    private function startProcess(): string
    {
        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('refusalFor')->andReturn(None::create());
        $launcher->shouldReceive('outputOf')->andReturn(None::create());
        $launcher->shouldReceive('usedSecondsOf')->andReturn(None::create());

        $this->app->make(CurrentRun::class)->enter($this->run);

        $data = CreateBackgroundProcessData::new('watch', 'gh run watch 5');
        $process = $this->asActor($this->agent, fn () => $this->dispatch(new CreateBackgroundProcessCommand($data)));

        $this->app->make(ShellSegmentCache::class)
            ->registerProcess($this->agent->actorId(), $process->id, $data->command, self::PROCESS_TOKEN);

        return $process->id;
    }

    /**
     * Asserts that no request with this in its address went to GitHub.
     */
    private function assertNothingReached(string $path): void
    {
        Http::assertNotSent(static fn (Request $sent): bool => str_contains($sent->url(), $path));
    }

    /**
     * What the command line gets when it sends the request, the way the front door passes it on.
     */
    private function githubRequest(
        string $method,
        string $address,
        string $body = '',
        string $token = self::TOKEN,
        string $name = 'journal',
        string $accept = 'application/vnd.github+json',
    ): TestResponse {
        return $this->call($method, "/git/github/{$address}", server: [
            'HTTP_AUTHORIZATION' => "token {$name}:{$token}",
            'CONTENT_TYPE' => 'application/json; charset=utf-8',
            'HTTP_ACCEPT' => $accept,
            ...($body === '' ? [] : ['CONTENT_LENGTH' => (string) strlen($body)]),
        ], content: $body);
    }
}
