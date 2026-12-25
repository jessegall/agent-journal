<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Docker\Dto\ContainerStart;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Support\FetchKeyKeeper;
use Domain\Integrations\Support\GitRemoteSettings;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Jobs\PrepareProjectRepository;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(GitRemoteSettings::class)]
final class GitRemoteSettingsTest extends EngineTestCase
{
    use PlaysGitServer;
    use SeedsAccounts;
    use SeedsStorage;

    private const string LOGIN = 'http.http://journal:54700/.extraHeader';

    private const string SERVER_RELAY = 'url.http://journal:54700/git/server/git.example.com:3000/.insteadOf';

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

    public function test_git_reads_github_and_the_servers_of_the_chat_with_a_key_of_the_agent(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $chat = $this->domain(InboxesApi::class)->createFor($user, 'Work', [$user, $agent]);

        $this->accountOnServer($user);
        $this->workInRun($agent, $chat->id);

        $settings = $this->settings()->settingsFor($agent->actorId());
        $caller = $this->callerOf($settings);

        $this->assertSame('https://github.com/', $settings['url.http://journal:54700/git/github/.insteadOf']);
        $this->assertSame('https://git.example.com:3000/', $settings[self::SERVER_RELAY]);
        $this->assertSame($agent->actorId(), $caller->actorId);
        $this->assertSame([InboxSubject::of($chat->id)], $caller->subjects);
    }

    public function test_an_agent_whose_chat_has_no_server_reads_github_alone(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();

        $this->accountOnServer($this->newActor());
        $this->workInRun($agent, $this->domain(InboxesApi::class)->createFor($user, 'Work', [$user, $agent])->id);

        $this->assertArrayNotHasKey(self::SERVER_RELAY, $this->settings()->settingsFor($agent->actorId()));
        $this->assertSame([], $this->settings()->settingsForRemote(self::SITE, $agent->actorId()));
    }

    public function test_a_user_reads_a_repository_on_their_server_with_a_key_for_that_one(): void
    {
        $user = $this->actor();

        $this->accountOnServer($user);

        $settings = $this->settings()->settingsForRemote(self::SITE, $user->actorId());
        $caller = $this->callerOf($settings);

        $this->assertSame('https://git.example.com:3000/', $settings[self::SERVER_RELAY]);
        $this->assertSame($user->actorId(), $caller->actorId);
        $this->assertSame('git.example.com:3000/Team/sub/Site', $caller->onlyRepository->get()->displayName());
    }

    #[TestWith(['https://git.example.com/Team/sub/Site.git'])]
    #[TestWith(['https://github.com/octo-test/hello.git'])]
    #[TestWith(['https://gitlab.com/group/site.git'])]
    #[TestWith(['no address'])]
    public function test_a_remote_elsewhere_gets_no_settings_and_no_other_address(string $remote): void
    {
        $user = $this->actor();

        $this->accountOnServer($user);

        $this->assertSame([], $this->settings()->settingsForRemote($remote, $user->actorId()));
        $this->assertTrue($this->settings()->addressOf($remote, $user->actorId())->isEmpty());
    }

    #[TestWith(['git@git.example.com:Team/sub/Site.git', self::SITE])]
    #[TestWith(['ssh://git@git.example.com:2222/Team/sub/Site.git', self::SITE])]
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
