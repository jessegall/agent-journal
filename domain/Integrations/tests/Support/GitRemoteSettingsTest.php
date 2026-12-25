<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Support\FetchKeyStore;
use Domain\Integrations\Support\GitRemoteSettings;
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
        $this->assertSame([], $this->settings()->settingsToRead(self::SITE, $agent->actorId()));
    }

    public function test_a_user_reads_a_repository_on_their_server_with_a_key_for_that_one(): void
    {
        $user = $this->actor();

        $this->accountOnServer($user);

        $settings = $this->settings()->settingsToRead(self::SITE, $user->actorId());
        $caller = $this->callerOf($settings);

        $this->assertSame('https://git.example.com:3000/', $settings[self::SERVER_RELAY]);
        $this->assertSame($user->actorId(), $caller->actorId);
        $this->assertSame('git.example.com:3000/Team/sub/Site', $caller->ownRepository->get()->displayName());
    }

    #[TestWith(['https://git.example.com/Team/sub/Site.git'])]
    #[TestWith(['https://github.com/octo-test/hello.git'])]
    #[TestWith(['https://gitlab.com/group/site.git'])]
    #[TestWith(['no address'])]
    public function test_a_remote_elsewhere_gets_no_settings_and_no_other_address(string $remote): void
    {
        $user = $this->actor();

        $this->accountOnServer($user);

        $this->assertSame([], $this->settings()->settingsToRead($remote, $user->actorId()));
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

        return $this->app->make(FetchKeyStore::class)->callerWith(Str::after($login, ':'))->get();
    }
}
