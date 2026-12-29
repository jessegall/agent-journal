<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Support\FetchKeyKeeper;
use Domain\Integrations\Support\GitRemoteSettings;
use Domain\Integrations\Support\ServiceSwitchReader;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Jobs\PrepareProjectRepository;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GitRemoteSettings::class)]
final class GitRemoteSettingsTest extends EngineTestCase
{
    use PlaysGitServer;
    use SeedsAccounts;
    use SeedsIntegrations;
    use SeedsStorage;

    private const string LOGIN = 'http.http://journal:54700/.extraHeader';

    private const string SERVER_RELAY = 'url.http://journal:54700/git/server/git.example.com:3000/.insteadOf';

    private const string GITHUB_RELAY = 'url.http://journal:54700/git/github/.insteadOf';

    private const string SITE = 'https://git.example.com:3000/Team/sub/Site.git';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeSecrets();
        $this->playGitServer();
    }

    #[TestWith([self::SITE, self::SERVER_RELAY, 'https://git.example.com:3000/'])]
    #[TestWith(['https://github.com/octo-test/hello', self::GITHUB_RELAY, 'https://github.com/'])]
    public function test_an_agent_reads_one_remote_with_a_key_for_that_one_and_the_chats_of_its_work(
        string $remote,
        string $relay,
        string $server,
    ): void {
        $user = $this->actor();
        $agent = $this->agentActor();
        $chat = $this->domain(InboxesApi::class)->createFor($user, 'Work', [$user, $agent]);

        $this->accountOnServer($user);
        $this->workInRun($agent, $chat->id);

        $settings = $this->settings()->settingsForRemote($remote, $agent->actorId());
        $caller = $this->callerOf($settings);

        $this->assertSame($server, $settings[$relay]);
        $this->assertSame($agent->actorId(), $caller->actorId);
        $this->assertSame([InboxSubject::of($chat->id)], $caller->subjects);
        $this->assertTrue($caller->onlyRepository->get()->equals(RepositoryAddress::read($remote)->get()));
    }

    public function test_an_agent_whose_chat_has_no_server_gets_no_settings_for_it(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();

        $this->accountOnServer($this->newActor());
        $this->workInRun($agent, $this->domain(InboxesApi::class)->createFor($user, 'Work', [$user, $agent])->id);

        $this->assertSame([], $this->settings()->settingsForRemote(self::SITE, $agent->actorId()));
    }

    public function test_a_user_reads_a_repository_on_their_server_with_a_key_for_that_one(): void
    {
        $user = $this->actor();

        $account = $this->accountOnServer($user);

        $settings = $this->settings()->settingsForRemote(self::SITE, $user->actorId());
        $caller = $this->callerOf($settings);

        $this->assertSame('https://git.example.com:3000/', $settings[self::SERVER_RELAY]);
        $this->assertSame($user->actorId(), $caller->actorId);
        $this->assertSame('git.example.com:3000/Team/sub/Site', $caller->onlyRepository->get()->displayName());
        $this->assertSame([$account->shortName()], $this->settings()->accountNamesFor(self::SITE, $user->actorId()));
        $this->assertSame([], $this->settings()->accountNamesFor(self::SITE, $this->newActor()->actorId()));
    }

    public function test_a_user_reads_a_repository_on_github_with_their_own_account(): void
    {
        $this->fakeGithub();

        $user = $this->actor();

        $this->connectedAccount($user);
        $this->connectedAccount($this->newActor());

        $remote = 'https://github.com/octo-test/hello';
        $settings = $this->settings()->settingsForRemote($remote, $user->actorId());
        $caller = $this->callerOf($settings);

        $this->assertSame('https://github.com/', $settings[self::GITHUB_RELAY]);
        $this->assertSame($user->actorId(), $caller->actorId);
        $this->assertCount(1, $this->settings()->accountNamesFor($remote, $user->actorId()));

        Http::fake(['github.com/octo-test/hello.git/*' => Http::response('refs')]);
        $this->withExceptionHandling();

        $login = Str::after($settings[self::LOGIN], 'Authorization: ');

        $this->get('/git/github/octo-test/hello.git/info/refs?service=git-upload-pack', ['Authorization' => $login])
            ->assertOk();

        Http::assertSent(fn (Request $sent): bool => str_starts_with($sent->url(), 'https://github.com/')
            && str_contains($this->loginIn($sent), self::FAKE_TOKEN));
    }

    public function test_a_user_with_two_accounts_on_github_is_read_with_either(): void
    {
        $this->fakeGithub();
        $this->fakeGithubRepositories();

        $user = $this->actor();

        $this->connectedAccount($user);
        $this->namedAccount($user, 'Second', 'second-token-for-tests');

        $names = $this->settings()->accountNamesFor('https://github.com/octo-test/hello', $user->actorId());

        $this->assertCount(2, $names);
        $this->assertContains('Second', $names);

        $other = $this->newActor()->actorId();

        $this->assertSame([], $this->settings()->accountNamesFor('https://github.com/octo-test/hello', $other));
    }

    #[TestWith([ServiceSwitchReader::GITHUB, 'https://github.com/octo-test/hello'])]
    #[TestWith([ServiceSwitchReader::GIT_SERVER, self::SITE])]
    public function test_git_gets_no_key_for_a_service_that_is_off(string $switch, string $remote): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $chat = $this->domain(InboxesApi::class)->createFor($user, 'Work', [$user, $agent]);

        $this->accountOnServer($user);
        $this->workInRun($agent, $chat->id);

        $this->assertNotSame([], $this->settings()->settingsForRemote($remote, $agent->actorId()));

        $this->dispatch(new UpdateSettingCommand($switch, false));

        $this->assertSame([], $this->settings()->settingsForRemote($remote, $agent->actorId()));
        $this->assertSame([], $this->settings()->accountNamesFor($remote, $user->actorId()));
    }

    #[TestWith(['https://git.example.com/Team/sub/Site.git'])]
    #[TestWith(['https://gitlab.com/group/site.git'])]
    #[TestWith(['no address'])]
    public function test_a_remote_elsewhere_gets_no_settings_and_no_other_address(string $remote): void
    {
        $user = $this->actor();

        $this->accountOnServer($user);

        $this->assertSame([], $this->settings()->settingsForRemote($remote, $user->actorId()));
        $this->assertSame([], $this->settings()->accountNamesFor($remote, $user->actorId()));
        $this->assertTrue($this->settings()->addressOf($remote, $user->actorId())->isEmpty());
    }

    #[TestWith(['git@git.example.com:Team/sub/Site.git', self::SITE])]
    #[TestWith(['ssh://git@git.example.com:2222/Team/sub/Site.git', self::SITE])]
    #[TestWith(['git@git.example.com:2222/Team/Site.git', 'https://git.example.com:3000/2222/Team/Site.git'])]
    #[TestWith(['https://git.example.com:3000/Team/sub/Site', 'https://git.example.com:3000/Team/sub/Site'])]
    #[TestWith(['https://ada:word@git.example.com:3000/Team/sub/Site.git', self::SITE])]
    public function test_a_remote_on_a_server_of_the_user_has_its_address_on_the_web(string $remote, string $address): void
    {
        $user = $this->actor();

        $this->accountOnServer($user);

        $this->assertSame($address, $this->settings()->addressOf($remote, $user->actorId())->get());
        $this->assertTrue($this->settings()->addressOf($remote, $this->newActor()->actorId())->isEmpty());
    }

    public function test_a_user_starts_a_project_from_an_address_on_their_server_that_is_written_for_ssh(): void
    {
        $user = $this->actor();

        $this->accountOnServer($user);

        $docker = $this->agentsDocker();

        Queue::fake([PrepareProjectRepository::class]);

        $remote = 'git@git.example.com:Team/sub/Site.git';
        $created = $this->dispatch(new CreateProjectCommand(CreateProjectData::clonedFrom($remote, 'main')));
        $project = Project::query()->findOrFail($created->id);
        $work = new PrepareProjectRepository($project->id, $project->allOperations()->sole()->id);

        $this->app->make(Dispatcher::class)->dispatchSync($work);

        $clone = array_last(array_filter(
            $docker->startedContainers,
            static fn (ContainerStart $start): bool => $start->environment->has('GIT_CONFIG_COUNT'),
        ));

        $login = $clone->environment->valueOf('GIT_CONFIG_VALUE_0')->get();
        $relay = '/git/server/git.example.com:3000/';
        $list = '.git/info/refs?service=git-upload-pack';

        $this->assertSame(self::SITE, $project->remote->get());
        $this->assertSame(self::SITE, $clone->environment->valueOf('REMOTE')->get());
        $this->assertSame(['journal'], array_keys($clone->hosts));

        $this->withExceptionHandling();

        $headers = ['Authorization' => Str::after($login, 'Authorization: ')];

        $this->get("{$relay}Team/sub/Site{$list}", $headers)->assertOk();
        $this->get("{$relay}Team/tools{$list}", $headers)->assertNotFound();
    }

    /**
     * The settings under test.
     */
    private function settings(): GitRemoteSettings
    {
        return $this->app->make(GitRemoteSettings::class);
    }

    /**
     * The name and key a request signs in with.
     */
    private function loginIn(Request $request): string
    {
        return (string) base64_decode(Str::after($request->header('Authorization')[0] ?? '', 'Basic '), strict: true);
    }

    /**
     * Who the key in the settings reads for.
     *
     * @param  array<string, string>  $settings
     * @return ContainerCaller
     */
    private function callerOf(array $settings): ContainerCaller
    {
        $login = (string) base64_decode(Str::after($settings[self::LOGIN], 'Basic '), strict: true);

        return $this->app->make(FetchKeyKeeper::class)->callerWith(Str::after($login, ':'))->get();
    }
}
