<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Http\Controllers\RelayGitController;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\ProjectGithubAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Projects\Data\CreateProjectData;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Middleware\ValidatePostSize;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(RelayGitController::class)]
final class RelayGitControllerTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsIntegrations;

    private const string TOKEN = 'a-run-token-of-forty-characters-for-the-test';

    /**
     * The address that lists a repository's branches.
     */
    private const string DISCOVERY = 'info/refs';

    /**
     * What GitHub gives back.
     */
    private const string RESPONSE = '001e# service=git-upload-pack';

    /**
     * The token of a second account.
     */
    private const string SECOND_TOKEN = 'a-second-fake-token';

    /**
     * A token GitHub no longer accepts.
     */
    private const string EXPIRED_TOKEN = 'an-expired-fake-token';

    private string $accountId = '';

    public function test_git_lists_the_branches_with_the_login_of_the_connected_account_and_never_sees_it(): void
    {
        $agent = $this->agentOfConnectedOwner();

        $response = $this->gitRequest($agent, 'GET', self::DISCOVERY.'?service=git-upload-pack');

        $response->assertOk()->assertHeader('Cache-Control', 'no-store, private');

        $this->assertSame(self::RESPONSE, $response->streamedContent());
        $this->assertStringNotContainsString(self::FAKE_TOKEN, (string) $response->headers);

        Http::assertSent(static fn (
            Request $sent,
        ): bool => $sent->url() === 'https://github.com/octo-test/hello.git/info/refs?service=git-upload-pack'
            && $sent->hasHeader('Authorization', 'Basic '.base64_encode('x-access-token:'.self::FAKE_TOKEN)));
    }

    public function test_the_repository_that_is_sent_is_the_one_that_was_judged(): void
    {
        $agent = $this->agentOfConnectedOwner();

        $this->gitRequest($agent, 'GET', self::DISCOVERY.'?service=git-upload-pack', repository: 'Hello.git.git');

        Http::assertSent(static fn (Request $sent): bool => str_contains($sent->url(), '/octo-test/hello.git/info'));
        Http::assertNotSent(static fn (Request $sent): bool => str_contains(mb_strtolower($sent->url()), '.git.git'));
    }

    public function test_a_push_passes_its_bytes_on_to_github(): void
    {
        $agent = $this->agentOfConnectedOwner();

        $this->gitRequest($agent, 'GET', self::DISCOVERY.'?service=git-receive-pack')->assertOk();
        $this->gitRequest($agent, 'POST', 'git-receive-pack', 'the-commits', headers: [
            'HTTP_ACCEPT' => 'application/x-git-receive-pack-result',
        ])->assertOk();

        Http::assertSent(static fn (
            Request $sent,
        ): bool => $sent->url() === 'https://github.com/octo-test/hello.git/git-receive-pack'
            && $sent->hasHeader('Accept', 'application/x-git-receive-pack-result')
            && $sent->body() === 'the-commits');
    }

    public function test_a_push_with_more_bytes_than_allowed_never_reaches_github(): void
    {
        $this->withExceptionHandling();

        $agent = $this->agentOfConnectedOwner();

        $this->gitRequest($agent, 'GET', self::DISCOVERY.'?service=git-receive-pack')->assertOk();

        // The machine of the tests has a lower limit in PHP than the journal's own image.
        $this->withoutMiddleware(ValidatePostSize::class);

        $limit = 1024 ** 3;

        $this->gitRequest(
            $agent,
            'POST',
            'git-receive-pack',
            'x',
            headers: ['CONTENT_LENGTH' => (string) $limit],
        )->assertOk();

        $this->gitRequest($agent, 'POST', 'git-receive-pack', 'x', headers: ['CONTENT_LENGTH' => (string) ($limit + 1)])
            ->assertStatus(413);

        $this->assertSame(1, $this->pushesToGithub());
    }

    public function test_a_push_whose_outcome_is_unknown_is_not_sent_again(): void
    {
        $this->withExceptionHandling();

        $agent = $this->agentOfConnectedOwner();

        $this->gitRequest(
            $agent,
            'GET',
            self::DISCOVERY.'?service=git-receive-pack',
            repository: 'silent.git',
        )->assertOk();

        $this->gitRequest($agent, 'POST', 'git-receive-pack', 'the-commits', 'silent.git')->assertStatus(502);

        $this->assertSame(1, $this->pushesToGithub());
    }

    public function test_only_the_headers_of_git_pass_and_no_redirect_is_followed(): void
    {
        $this->withExceptionHandling();

        $agent = $this->agentOfConnectedOwner();
        $address = self::DISCOVERY.'?service=git-upload-pack';

        $this->gitRequest($agent, 'GET', $address, headers: [
            'HTTP_GIT_PROTOCOL' => 'version=2',
            'HTTP_COOKIE' => 'private=1',
            'HTTP_X_PRIVATE' => 'private',
        ])->assertOk();

        Http::assertSent(static fn (Request $sent): bool => $sent->hasHeader('Git-Protocol', 'version=2')
            && ! $sent->hasHeader('X-Private')
            && ! $sent->hasHeader('Cookie'));

        $this->gitRequest($agent, 'GET', $address, repository: 'moved.git')->assertNotFound();

        Http::assertNotSent(
            static fn (Request $sent): bool => str_starts_with($sent->url(), 'https://elsewhere.example'),
        );
    }

    public function test_the_settings_of_git_in_the_image_lead_github_to_this_route_and_leave_other_hosts_alone(): void
    {
        preg_match(
            '/git config --system (url\.\S+\.insteadOf) (\S+)/',
            File::get(app_path('Drivers/resources/Dockerfile')),
            $setting,
        );

        $environment = [
            'GIT_CONFIG_COUNT' => '1',
            'GIT_CONFIG_KEY_0' => $setting[1],
            'GIT_CONFIG_VALUE_0' => $setting[2],
        ];

        $addressOf = static fn (string $remote): string => trim(
            Process::env($environment)->run(['git', 'ls-remote', '--get-url', $remote])->throw()->output(),
        );

        $relayed = $addressOf('https://github.com/octo-test/hello.git');

        $route = $this->app->make(Router::class)
            ->getRoutes()
            ->match(\Illuminate\Http\Request::create("{$relayed}/info/refs"));

        $this->assertSame('integrations.git.relay', $route->getName());

        $actual = $addressOf('https://example.com/octo-test/hello.git');

        $this->assertSame(
            'https://example.com/octo-test/hello.git',
            $actual,
        );
    }

    public function test_a_push_without_its_list_of_branches_is_not_found(): void
    {
        $this->withExceptionHandling();

        $agent = $this->agentOfConnectedOwner();

        $this->gitRequest($agent, 'POST', 'git-receive-pack', 'the-commits')->assertNotFound();

        $this->assertNothingReachedGithub();
    }

    public function test_the_push_stops_when_the_account_is_disconnected_after_the_list_of_branches(): void
    {
        $this->withExceptionHandling();

        $agent = $this->agentOfConnectedOwner();
        $owner = $this->current()->actor();

        $this->gitRequest($agent, 'GET', self::DISCOVERY.'?service=git-receive-pack')->assertOk();

        $this->asActor($owner, fn () => $this->dispatch(new DeleteIntegrationAccountCommand($this->accountId)));

        $this->gitRequest($agent, 'POST', 'git-receive-pack', 'the-commits')->assertNotFound();
    }

    public function test_an_address_that_is_no_list_fetch_or_push_is_not_found(): void
    {
        $this->withExceptionHandling();

        $agent = $this->agentOfConnectedOwner();

        $this->gitRequest($agent, 'GET', self::DISCOVERY.'?service=git-upload-archive')->assertNotFound();
        $this->gitRequest($agent, 'GET', self::DISCOVERY)->assertNotFound();
        $this->gitRequest($agent, 'POST', self::DISCOVERY.'?service=git-upload-pack')->assertNotFound();
        $this->gitRequest($agent, 'GET', 'git-receive-pack')->assertNotFound();
        $this->gitRequest($agent, 'GET', 'settings')->assertNotFound();

        $this->assertNothingReachedGithub();
    }

    public function test_an_agent_without_a_connected_account_reaches_public_repositories_without_a_login(): void
    {
        $this->agentOfConnectedOwner();

        $stranger = $this->agentActor();

        $this->startRun($stranger);

        $this->gitRequest($stranger, 'GET', self::DISCOVERY.'?service=git-upload-pack')->assertOk();

        Http::assertSent(static fn (Request $sent): bool => str_starts_with($sent->url(), 'https://github.com/')
            && ! $sent->hasHeader('Authorization'));
    }

    public function test_an_agent_that_was_removed_from_the_chat_reaches_github_without_the_login(): void
    {
        $agent = $this->agentOfConnectedOwner();
        $chat = $this->domain(InboxesApi::class)->findMany(InboxFilters::forActor($agent))->sole();

        $this->dispatch(new RemoveInboxMemberCommand($chat->id, $agent->actorId()));

        $this->gitRequest($agent, 'GET', self::DISCOVERY.'?service=git-upload-pack')->assertOk();

        Http::assertSent(static fn (Request $sent): bool => str_starts_with($sent->url(), 'https://github.com/')
            && ! $sent->hasHeader('Authorization'));
    }

    public function test_a_repository_github_wants_a_login_for_is_not_found(): void
    {
        $this->agentOfConnectedOwner();

        $agent = $this->agentActor();

        $this->startRun($agent);

        $response = $this->gitRequest(
            $agent,
            'GET',
            self::DISCOVERY.'?service=git-upload-pack',
            repository: 'closed.git',
        );

        $response->assertNotFound()->assertHeaderMissing('WWW-Authenticate')->assertSeeText(__(
            'integrations.account_refused.none_reaches',
            ['repository' => 'octo-test/closed'],
        ));
    }

    public function test_the_project_s_own_connection_is_used_before_a_newer_one(): void
    {
        $agent = $this->agentOfConnectedOwner();

        $this->workInProjectOf($this->accountId);
        $this->openEverywhere($this->namedAccount($this->current()->actor(), 'Newer', self::SECOND_TOKEN));

        $this->gitRequest($agent, 'GET', self::DISCOVERY.'?service=git-upload-pack')->assertOk();

        $this->assertSame([self::FAKE_TOKEN], $this->tokensGithubGot());
    }

    public function test_a_project_s_expired_connection_is_named_and_no_other_is_used_in_its_place(): void
    {
        $agent = $this->agentOfConnectedOwner();
        $owner = $this->current()->actor();
        $expired = $this->openEverywhere($this->namedAccount($owner, 'Build checker', self::EXPIRED_TOKEN));

        $this->workInProjectOf($expired->id, 'octo-test/private');

        $read = $this->gitRequest(
            $agent,
            'GET',
            self::DISCOVERY.'?service=git-upload-pack',
            repository: 'private.git',
        );

        $push = $this->gitRequest(
            $agent,
            'GET',
            self::DISCOVERY.'?service=git-receive-pack',
            repository: 'private.git',
        );

        $words = [
            'account' => 'Build checker',
            'repository' => 'octo-test/private',
        ];

        $read->assertNotFound()->assertSeeText(__('integrations.account_refused.cannot_read', $words));
        $push->assertNotFound()->assertSeeText(__('integrations.account_refused.cannot_push', $words));

        $this->assertStringStartsWith('text/plain', (string) $read->headers->get('Content-Type'));
        $this->assertNotContains(self::FAKE_TOKEN, $this->tokensGithubGot());
    }

    #[WritesRecords('a connection an earlier version of the service declared')]
    public function test_a_project_s_connection_that_waits_for_approval_is_not_replaced_by_another(): void
    {
        $agent = $this->agentOfConnectedOwner();
        $waiting = $this->openEverywhere($this->namedAccount($this->current()->actor(), 'Build checker', self::SECOND_TOKEN));

        $this->workInProjectOf($waiting->id, 'octo-test/private');

        IntegrationAccount::query()->whereKey($waiting->id)->update(['connection_hash' => 'an-older-connection']);

        $this->gitRequest(
            $agent,
            'GET',
            self::DISCOVERY.'?service=git-upload-pack',
            repository: 'private.git',
        )->assertNotFound();

        $this->assertSame([''], $this->tokensGithubGot());
    }

    public function test_without_a_connection_of_the_project_the_one_that_reaches_the_repository_serves_the_push(): void
    {
        $agent = $this->agentOfConnectedOwner();

        $this->openEverywhere($this->namedAccount($this->current()->actor(), 'Newer', self::EXPIRED_TOKEN));

        $this->gitRequest(
            $agent,
            'GET',
            self::DISCOVERY.'?service=git-receive-pack',
            repository: 'private.git',
        )->assertOk();

        $this->gitRequest($agent, 'POST', 'git-receive-pack', 'the-commits', 'private.git')->assertOk();

        $this->assertSame([self::EXPIRED_TOKEN, self::FAKE_TOKEN, self::FAKE_TOKEN], $this->tokensGithubGot());
    }

    #[TestWith(['git-upload-pack'])]
    #[TestWith(['git-receive-pack'])]
    public function test_a_repository_that_is_not_on_the_list_of_the_chat_never_gets_the_key(string $service): void
    {
        $this->withExceptionHandling();

        $agent = $this->agentOfConnectedOwner();
        $chat = $this->domain(InboxesApi::class)->findMany(InboxFilters::forActor($agent))->sole();
        $account = IntegrationAccount::query()->findOrFail($this->accountId);

        $this->seedAsCommand(static fn () => ChatAccount::create($account, $chat->id, ChatAccountAccess::Chosen));

        $discovery = self::DISCOVERY."?service={$service}";
        $refusal = $this->gitRequest($agent, 'GET', $discovery, repository: 'private.git')->assertNotFound();

        $reason = __('integrations.account_refused.not_listed', ['repository' => 'octo-test/private']);

        $this->assertSame("{$reason}\n", $refusal->getContent());
        $this->gitRequest($agent, 'GET', $discovery)->assertOk();
        $this->assertSame(['', ''], $this->tokensGithubGot());
    }

    public function test_in_a_chat_with_somebody_else_git_says_that_its_owner_chooses_an_account(): void
    {
        $this->withExceptionHandling();

        $agent = $this->agentOfConnectedOwner();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->findMany(InboxFilters::forActor($agent))->sole();

        $inboxes->addMember($chat->id, $this->newActor()->actorId());

        $refusal = $this->gitRequest(
            $agent,
            'GET',
            self::DISCOVERY.'?service=git-upload-pack',
            repository: 'private.git',
        )->assertNotFound();

        $line = __('integrations.account_refused.not_chosen', ['service' => 'GitHub']);

        $this->assertSame("{$line}\n", $refusal->getContent());
        $this->assertSame([''], $this->tokensGithubGot());
    }

    public function test_a_request_without_the_token_of_an_open_run_is_refused(): void
    {
        $this->agentOfConnectedOwner();

        $this->call(
            'GET',
            $this->addressOf(self::DISCOVERY).'?service=git-upload-pack',
            server: ['HTTP_AUTHORIZATION' => self::loginOf('journal', 'another-token')],
        )
            ->assertUnauthorized()
            ->assertHeader('WWW-Authenticate');

        $this->assertNothingReachedGithub();
    }

    /**
     * An agent in a chat with a user whose GitHub account is connected.
     */
    private function agentOfConnectedOwner(): Actor
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        Http::fake([
            'github.com/octo-test/closed.git/*' => Http::response('', 401),
            'github.com/octo-test/private.git/*' => static fn (Request $sent) => Http::response(
                self::RESPONSE,
                in_array(self::tokenIn($sent), [self::FAKE_TOKEN, self::SECOND_TOKEN], true) ? 200 : 401,
            ),
            'github.com/octo-test/moved.git/*' => Http::response('', 302, ['Location' => 'https://elsewhere.example/']),
            'github.com/octo-test/silent.git/git-receive-pack' => Http::failedConnection(),
            'github.com/*' => Http::response(
                self::RESPONSE,
                200,
                ['Content-Type' => 'application/x-git-upload-pack-advertisement'],
            ),
        ]);

        $owner = $this->actor();
        $agent = $this->agentActor();

        $this->accountId = $this->openEverywhere($this->connectedAccount($owner))->id;

        $chat = $this->inboxWith($owner, $agent);

        $this->startRun($agent, $chat->id);

        return $agent;
    }

    /**
     * Lets every agent work in a project that was given the account for the repository.
     */
    private function workInProjectOf(string $accountId, string $repository = 'octo-test/hello'): void
    {
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Garden planner')));

        $this->seedAsCommand(static fn () => ProjectGithubAccount::create(
            IntegrationAccount::query()->findOrFail($accountId),
            $project->id,
            $repository,
        ));

        $working = $this->createStub(WorkingProjectReader::class);

        $working->method('projectOf')->willReturn(new Some($project->id));

        $this->app->instance(WorkingProjectReader::class, $working);
    }

    /**
     * The tokens Git's requests reached GitHub with, in their order; empty for a request as anyone.
     *
     * @return list<string>
     */
    private function tokensGithubGot(): array
    {
        return Http::recorded(static fn (Request $sent): bool => str_starts_with($sent->url(), 'https://github.com/'))
            ->map(static fn (array $exchange): string => self::tokenIn($exchange[0]))
            ->values()
            ->all();
    }

    /**
     * The token the request signs in with; empty for a request as anyone.
     */
    private static function tokenIn(Request $sent): string
    {
        $login = base64_decode(Str::after($sent->header('Authorization')[0] ?? '', 'Basic '), true);

        return Str::after((string) $login, ':');
    }

    /**
     * Opens a run of the agent in the chat, whose token is its own.
     */
    private function startRun(Actor $agent, string $chatId = 'none'): void
    {
        $tokenHash = DriverRun::hashOf($this->tokenOf($agent));

        $this->dispatch(
            new CreateDriverRunCommand(
                $agent->actorId(),
                $chatId,
                $tokenHash,
                driver: StreamJsonDriver::class,
                workingFolder: None::create(),
            ),
        );
    }

    /**
     * What Git gets when it sends the request to the journal as the agent's run.
     *
     * @param  Actor  $agent
     * @param  string  $method
     * @param  string  $operation
     * @param  string  $body
     * @param  string  $repository
     * @param  array<string, string>  $headers
     * @return TestResponse
     */
    private function gitRequest(
        Actor $agent,
        string $method,
        string $operation,
        string $body = '',
        string $repository = 'hello.git',
        array $headers = [],
    ): TestResponse {
        return $this->call($method, $this->addressOf($operation, $repository), server: [
            'HTTP_AUTHORIZATION' => self::loginOf('journal', $this->tokenOf($agent)),
            'CONTENT_TYPE' => "application/x-{$operation}-request",
            ...$headers,
        ], content: $body);
    }

    /**
     * The journal's address for the operation on the repository.
     */
    private function addressOf(string $operation, string $repository = 'hello.git'): string
    {
        return "/git/github/octo-test/{$repository}/{$operation}";
    }

    /**
     * The login Git sends.
     */
    private static function loginOf(string $username, string $password): string
    {
        return 'Basic '.base64_encode("{$username}:{$password}");
    }

    /**
     * How many pushes went to GitHub.
     */
    private function pushesToGithub(): int
    {
        return Http::recorded(
            static fn (Request $sent): bool => str_ends_with($sent->url(), '/git-receive-pack'),
        )->count();
    }

    /**
     * Asserts that no request of Git went to GitHub.
     */
    private function assertNothingReachedGithub(): void
    {
        Http::assertNotSent(static fn (Request $sent): bool => str_starts_with($sent->url(), 'https://github.com/'));
    }

    /**
     * The token of the agent's run.
     */
    private function tokenOf(Actor $agent): string
    {
        return self::TOKEN.$agent->actorId();
    }
}
