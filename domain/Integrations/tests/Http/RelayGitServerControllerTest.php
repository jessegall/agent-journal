<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Dto\TransferSlot;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Http\Controllers\RelayGitServerController;
use Domain\Integrations\Jobs\RequestRefusedRepository;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\FetchKeyKeeper;
use Domain\Integrations\Support\ServiceSwitchReader;
use Domain\Integrations\Support\TransferSlotKeeper;
use Domain\Integrations\Tests\Support\PlaysGitServer;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * What Git of an agent reaches at a Git server somebody connected, and that nothing else gets the key.
 */
#[TestSubject(RelayGitServerController::class)]
final class RelayGitServerControllerTest extends EngineTestCase
{
    use PlaysGitServer;
    use SeedsAccounts;

    private const string TOKEN = 'a-run-token-of-forty-characters-for-the-test';

    private const string FETCH = 'info/refs?service=git-upload-pack';

    private const string PUSH = 'info/refs?service=git-receive-pack';

    private Actor $user;

    private Actor $agent;

    private IntegrationAccount $account;

    private string $chatId = '';

    /**
     * An agent in a chat of a user with an account at the server, whose list holds one repository of it.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake([RequestRefusedRepository::class]);

        $this->withExceptionHandling();
        $this->fakeSecrets();
        $this->playGitServer();

        $this->user = $this->actor();
        $this->agent = $this->agentActor();
        $this->account = $this->accountOnServer($this->user);
        $chat = $this->domain(InboxesApi::class)->createFor($this->user, 'Work', [$this->user, $this->agent]);
        $this->chatId = $chat->id;

        $this->setIn(ChatAccountAccess::Chosen);
        $this->list(self::WRITABLE);
        $this->startRun();

        Http::fake(['*' => Http::response('reached', 200)]);
    }

    public function test_an_agent_fetches_from_and_pushes_to_a_repository_on_the_list(): void
    {
        $this->git('GET', self::WRITABLE.'.git/'.self::FETCH)->assertOk();
        $this->git('GET', self::WRITABLE.'.git/'.self::PUSH)->assertOk();
        $this->git('POST', self::WRITABLE.'.git/git-receive-pack')->assertOk();

        $this->assertSame([
            'https://git.example.com:3000/Team/sub/Site.git/info/refs?service=git-upload-pack',
            'https://git.example.com:3000/Team/sub/Site.git/info/refs?service=git-receive-pack',
            'https://git.example.com:3000/Team/sub/Site.git/git-receive-pack',
        ], $this->sentWithKey());
    }

    public function test_a_name_without_an_ending_is_sent_as_git_wrote_it(): void
    {
        $this->git('GET', self::WRITABLE.'/'.self::FETCH)->assertOk();

        $this->assertSame(
            ['https://git.example.com:3000/Team/sub/Site/info/refs?service=git-upload-pack'],
            $this->sentWithKey(),
        );
    }

    #[TestWith([self::READABLE.'.git/'.self::FETCH])]
    #[TestWith([self::READABLE.'.git/'.self::PUSH])]
    #[TestWith(['team/sub/site.git/'.self::FETCH])]
    #[TestWith(['Team/sub/site.git/'.self::PUSH])]
    #[TestWith([self::PUBLIC.'.git/'.self::PUSH])]
    public function test_a_repository_that_is_not_on_the_list_never_gets_the_key_and_is_asked_for(string $path): void
    {
        $refusal = $this->git('GET', $path)->assertNotFound();

        $this->assertStringContainsString('git.example.com:3000/', (string) $refusal->getContent());
        $this->assertSame([], $this->sentWithKey());

        Bus::assertDispatched(RequestRefusedRepository::class, 1);
    }

    #[TestWith(['Team/sub/../../Team/tools.git/'.self::FETCH])]
    #[TestWith(['Team/sub/..%2F..%2FTeam/tools.git/'.self::FETCH])]
    #[TestWith(['Team/sub%252FSite.git/'.self::FETCH])]
    #[TestWith(['Team//sub/Site.git/'.self::FETCH])]
    #[TestWith(['Team/sub/Site.git%3Fx=/'.self::FETCH])]
    #[TestWith(['Site.git/'.self::FETCH])]
    public function test_an_address_that_names_no_single_repository_is_never_sent(string $path): void
    {
        $this->git('GET', $path)->assertNotFound();

        Http::assertNothingSent();
    }

    public function test_a_repository_anyone_reads_is_fetched_without_the_key(): void
    {
        $this->git('GET', self::PUBLIC.'.git/'.self::FETCH)->assertOk();

        $this->assertSame([], $this->sentWithKey());
    }

    #[TestWith(['git.example.com'])]
    #[TestWith(['git.example.com:3001'])]
    #[TestWith(['git.home.example'])]
    #[TestWith(['github.com'])]
    public function test_a_server_nobody_connected_is_not_relayed(string $server): void
    {
        $this->setIn(ChatAccountAccess::All);

        $this->git('GET', self::WRITABLE.'.git/'.self::FETCH, $server)->assertNotFound();

        Http::assertNothingSent();
    }

    public function test_a_server_of_a_user_outside_the_chat_is_not_relayed_either(): void
    {
        $bob = $this->newActor();

        $this->chatId = $this->domain(InboxesApi::class)->createFor($bob, 'Other work', [$bob, $this->agent])->id;
        $this->startRun('another-run-token-of-forty-characters-here');

        $this->git('GET', self::PUBLIC.'.git/'.self::FETCH, token: 'another-run-token-of-forty-characters-here')
            ->assertNotFound();

        Http::assertNothingSent();
    }

    public function test_a_transfer_above_the_twelve_of_an_agent_is_sent_back_with_a_line_git_prints(): void
    {
        $keeper = $this->app->make(TransferSlotKeeper::class);

        foreach (range(1, 12) as $number) {
            $keeper->slotFor(new ContainerCaller($this->agent->actorId()));
        }

        $busy = $this->git('GET', self::WRITABLE.'.git/'.self::FETCH);

        $busy->assertServiceUnavailable();

        $this->assertStringStartsWith('text/plain', (string) $busy->headers->get('Content-Type'));
        $this->assertSame(__('integrations.git_relay.busy')."\n", $busy->getContent());

        Http::assertNothingSent();
    }

    #[TestWith([''])]
    #[TestWith(['application/x-git-receive-pack-request'])]
    #[TestWith(['application/x-www-form-urlencoded'])]
    public function test_a_transfer_that_is_not_named_as_git_names_it_is_never_read(string $type): void
    {
        $this->git('GET', self::WRITABLE.'.git/'.self::FETCH)->assertOk();
        $this->git('POST', self::WRITABLE.'.git/git-upload-pack', type: $type)->assertStatus(415);

        $this->assertCount(1, $this->sentWithKey());
    }

    #[TestWith(['.docker/web/Caddyfile', ['54700', '{$JOURNAL_SITE}'], '54701'])]
    #[TestWith(['installer/helm/journal/files/Caddyfile', ['54708'], '54700'])]
    public function test_git_is_answered_only_where_agents_call_the_journal(
        string $file,
        array $publicPorts,
        string $agentPort,
    ): void {
        $settings = File::get(base_path($file));

        foreach ($publicPorts as $port) {
            $site = Str::match('/^:?'.preg_quote($port, '/').' \{\n(.+?)^\}/ms', $settings);

            $this->assertMatchesRegularExpression('/^\s*respond \/git\/\* 404$/m', $site);
        }

        $agents = Str::match('/^\tservers :'.$agentPort.' \{\n(.+?)^\t\}/ms', $settings);
        $longest = (int) Str::match('/^\s*write (\d+)m$/m', $agents) * 60;

        $this->assertMatchesRegularExpression('/^\s*read_body \d+m$/m', $agents);
        $this->assertGreaterThan(0, $longest);
        $this->assertGreaterThan($longest, TransferSlot::SECONDS);
    }

    public function test_the_service_is_read_from_the_address_alone(): void
    {
        $this->call('GET', '/git/server/'.self::SERVER.'/'.self::WRITABLE.'.git/info/refs', [
            'service' => ['git-upload-pack'],
        ], server: ['HTTP_AUTHORIZATION' => 'Basic '.base64_encode('journal:'.self::TOKEN)])->assertNotFound();

        $this->call('GET', '/git/server/'.self::SERVER.'/'.self::WRITABLE.'.git/'.self::FETCH, server: [
            'HTTP_AUTHORIZATION' => 'Basic '.base64_encode('journal:'.self::TOKEN),
            'CONTENT_TYPE' => 'application/json',
        ], content: '{"service":"git-receive-pack"}')->assertOk();

        $this->assertSame(
            ['https://git.example.com:3000/Team/sub/Site.git/info/refs?service=git-upload-pack'],
            $this->sentWithKey(),
        );
    }

    public function test_with_every_repository_open_the_server_still_decides(): void
    {
        $this->setIn(ChatAccountAccess::All);

        $this->git('GET', self::READABLE.'.git/'.self::FETCH)->assertOk();
        $this->git('GET', self::READABLE.'.git/'.self::PUSH)->assertNotFound();
        $this->git('GET', 'Team/none.git/'.self::FETCH)->assertNotFound();
    }

    public function test_an_account_that_is_off_gives_nothing(): void
    {
        $this->setIn(ChatAccountAccess::Off);

        $this->git('GET', self::WRITABLE.'.git/'.self::FETCH)->assertNotFound();

        $this->assertSame([], $this->sentWithKey());
    }

    public function test_while_git_servers_are_off_no_key_goes_out_and_public_repositories_stay_readable(): void
    {
        $this->git('GET', self::WRITABLE.'.git/'.self::FETCH)->assertOk();
        $this->dispatch(new UpdateSettingCommand(ServiceSwitchReader::GIT_SERVER, false));

        // What was listed before the switch is not fetched after it either.
        $this->git('POST', self::WRITABLE.'.git/git-upload-pack')->assertNotFound();

        $refused = $this->git('GET', self::WRITABLE.'.git/'.self::PUSH)->assertNotFound();
        $line = __('integrations.account_refused.service_off', ['service' => __('integrations.git_server.name')]);

        $this->assertSame("{$line}\n", $refused->getContent());
        $this->git('GET', self::PUBLIC.'.git/'.self::FETCH)->assertOk();
        $this->assertCount(1, $this->sentWithKey());

        Bus::assertNotDispatched(RequestRefusedRepository::class);
    }

    public function test_a_user_reads_the_one_repository_of_their_key_and_pushes_nowhere(): void
    {
        $address = RepositoryAddress::on(self::SERVER, self::READABLE)->get();
        $key = $this->app->make(FetchKeyKeeper::class)->issueFor($this->user->actorId(), $address);

        $this->git('GET', self::READABLE.'.git/'.self::FETCH, token: $key)->assertOk();
        $this->git('GET', self::WRITABLE.'.git/'.self::FETCH, token: $key)->assertNotFound();
        $this->git('GET', 'team/tools.git/'.self::FETCH, token: $key)->assertNotFound();
        $this->git('GET', self::READABLE.'.git/'.self::PUSH, token: $key)->assertUnauthorized();

        $this->get('/git/github/octo-test/hello.git/'.self::FETCH, [
            'Authorization' => 'Basic '.base64_encode("journal:{$key}"),
        ])->assertNotFound();

        $this->assertSame(['https://git.example.com:3000/Team/tools.git/'.self::FETCH], $this->sentWithKey());
    }

    public function test_the_key_of_an_agent_opens_the_one_repository_it_was_made_for(): void
    {
        $this->list(self::READABLE);

        $run = DriverRun::query()->sole();
        $address = RepositoryAddress::on(self::SERVER, self::READABLE)->get();
        $key = $this->app->make(FetchKeyKeeper::class)->issueFor($this->agent->actorId(), $address, new Some($run->asResource()));

        $this->git('GET', self::READABLE.'.git/'.self::FETCH, token: $key)->assertOk();
        $this->git('GET', self::WRITABLE.'.git/'.self::FETCH, token: $key)->assertNotFound();

        $this->get('/git/github/octo-test/hello.git/'.self::FETCH, [
            'Authorization' => 'Basic '.base64_encode("journal:{$key}"),
        ])->assertNotFound();

        $this->assertCount(1, $this->sentWithKey());
    }

    public function test_the_key_of_a_user_never_opens_the_account_of_somebody_else_in_the_chat(): void
    {
        $bob = $this->newActor();
        $address = RepositoryAddress::on(self::SERVER, self::WRITABLE)->get();
        $key = $this->app->make(FetchKeyKeeper::class)->issueFor($bob->actorId(), $address);

        $this->domain(InboxesApi::class)->addMember($this->chatId, $bob->actorId());

        $this->git('GET', self::WRITABLE.'.git/'.self::FETCH, token: $key)->assertNotFound();
        $this->assertSame([], $this->sentWithKey());
    }

    /**
     * The addresses that got the key of the account.
     *
     * @return list<string>
     */
    private function sentWithKey(): array
    {
        $login = 'Basic '.base64_encode(self::SERVER_USER.':'.self::SERVER_KEY);

        return Http::recorded(static fn (Request $sent): bool => $sent->hasHeader('Authorization', $login))
            ->map(static fn (array $pair): string => $pair[0]->url())
            ->values()
            ->all();
    }

    /**
     * What Git gets when it sends the request to the journal as the agent's run.
     */
    private function git(
        string $method,
        string $path,
        string $server = self::SERVER,
        string $token = self::TOKEN,
        string|null $type = null,
    ): TestResponse {
        return $this->call($method, "/git/server/{$server}/{$path}", server: [
            'HTTP_AUTHORIZATION' => 'Basic '.base64_encode("journal:{$token}"),
            'CONTENT_TYPE' => $type ?? 'application/x-'.basename($path).'-request',
        ]);
    }

    /**
     * Sets the account in the chat.
     */
    private function setIn(ChatAccountAccess $access): void
    {
        $this->seedAsCommand(fn () => ChatAccount::create($this->account, $this->chatId, $access));
    }

    /**
     * Puts the repository of the server on the list of the chat.
     */
    private function list(string $repository): void
    {
        $address = RepositoryAddress::on(self::SERVER, $repository)->get();

        $this->seedAsCommand(fn () => ChatRepository::create($this->chatId, $this->user->actorId(), $address));
    }

    /**
     * Opens a run of the agent in the chat.
     */
    private function startRun(string $token = self::TOKEN): void
    {
        $this->dispatch(new CreateDriverRunCommand(
            $this->agent->actorId(),
            $this->chatId,
            DriverRun::hashOf($token),
            driver: StreamJsonDriver::class,
            workingFolder: None::create(),
        ));
    }
}
