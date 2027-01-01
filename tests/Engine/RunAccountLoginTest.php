<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Drivers\Contracts\LockedFileSource;
use App\Drivers\Jobs\BuildEveryAgentImage;
use App\Drivers\Jobs\RunDriverUpdate;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Accounts\Commands\StartAccountLogin\StartAccountLoginCommand;
use App\Engine\Drivers\Accounts\Contracts\LoginLauncher;
use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;
use App\Engine\Drivers\Accounts\Enums\AccountLoginStatus;
use App\Engine\Drivers\Accounts\Enums\AccountLoginWait;
use App\Engine\Drivers\Accounts\Jobs\RunAccountLogin;
use App\Engine\Drivers\Accounts\Jobs\WatchAccountLogin;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Resources\AccountLoginResource;
use App\Engine\Options\Some;
use App\Engine\Sessions\Jobs\PrepareProviderImage;
use App\Engine\Sessions\DriverImageResolver;
use Illuminate\Contracts;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Queue;
use Tests\Drivers\SeenDocker;
use Tests\Drivers\SeenFileSource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RunAccountLogin::class)]
final class RunAccountLoginTest extends EngineTestCase
{
    /**
     * A long-lived token in the shape claude setup-token prints once its sign-in is done.
     */
    private const string SETUP_TOKEN = 'sk-ant-oat01-FAKEFAKEFAKEFAKE_fake-0001';

    public function test_a_login_runs_on_the_sign_in_worker_and_image_builds_on_the_image_workers(): void
    {
        $this->assertSame('signins', new RunAccountLogin('login-1')->connection);
        $this->assertSame('images', new PrepareProviderImage('claude')->connection);
        $this->assertSame('images', new BuildEveryAgentImage()->connection);

        $this->assertGreaterThan(
            new PrepareProviderImage('claude')->timeout,
            config('queue.connections.images.retry_after'),
        );

        $this->assertGreaterThan(
            new RunDriverUpdate()->timeout,
            config('queue.connections.images.retry_after'),
        );

        $this->assertGreaterThan(
            new RunAccountLogin('login-1')->timeout,
            config('queue.connections.signins.retry_after'),
        );
    }

    public function test_a_codex_device_login_shows_its_code_and_connects_the_account_it_wrote(): void
    {
        $root = $this->accountsRoot();
        $docker = $this->dockerPlaying('codex-login.txt');
        $login = $this->startedLogin(new CodexAccountProvider());

        mkdir("{$root}/logins/{$login->id}/config", 0777, true);

        file_put_contents("{$root}/logins/{$login->id}/config/auth.json", self::codexLoginFor('octo@example.test'));

        $this->runLogin($login);

        $login->refresh();

        $this->assertSame(AccountLoginStatus::Connected, $login->status);

        $this->assertSame(['https://auth.openai.com/codex/device', 'FAKE-CODE1'], [
            $login->challenge_url->get(),
            $login->challenge_code->get(),
        ]);

        $this->assertEquals(new CodexAccountProvider(), Account::query()->findOrFail($login->id)->provider);
        $this->assertSame('octo@example.test', Account::query()->findOrFail($login->id)->label);
        $this->assertFileExists("{$root}/{$login->id}/auth.json");
        $this->assertSame(['codex', 'login', '--device-auth'], $docker->startedContainers[0]->command);
    }

    public function test_a_claude_login_runs_setup_token_and_fails_when_it_ends_without_a_token(): void
    {
        $this->accountsRoot();

        $docker = $this->dockerPlaying('claude-setup-token.txt');
        $login = $this->startedLogin(new ClaudeAccountProvider());

        $this->runLogin($login);

        $login->refresh();

        $this->assertSame(AccountLoginStatus::Failed, $login->status);
        $this->assertStringStartsWith('https://claude.ai/oauth/authorize?', $login->challenge_url->get());
        $this->assertTrue($login->challenge_code->isEmpty());
        $this->assertStringContainsString('claude setup-token', $docker->startedContainers[0]->command[2]);
        $this->assertNull(Account::query()->find($login->id));
    }

    public function test_a_claude_login_connects_the_account_with_the_token_setup_token_printed(): void
    {
        $root = $this->accountsRoot();
        $docker = $this->dockerPlaying('claude-setup-token.txt');

        $docker->output .= self::SETUP_TOKEN."\r\n";

        $login = $this->startedLogin(new ClaudeAccountProvider());

        $this->runLogin($login);

        $login->refresh();

        $this->assertSame(AccountLoginStatus::Connected, $login->status);

        $written = json_decode((string) file_get_contents("{$root}/{$login->id}/.credentials.json"), true);

        $this->assertSame(self::SETUP_TOKEN, $written['claudeAiOauth']['accessToken']);
    }

    public function test_a_claude_login_whose_code_the_driver_refused_fails_with_a_reason_its_page_shows(): void
    {
        $this->accountsRoot();

        $docker = $this->dockerPlaying('claude-setup-token-code-refused.txt');

        $docker->isStillRunning = true;

        $login = $this->startedLogin(new ClaudeAccountProvider());

        $this->runLogin($login);

        $login->refresh();

        $this->assertSame(AccountLoginStatus::Failed, $login->status);
        $this->assertSame(__('core.engine.drivers.accounts.jobs.watch_login.code_refused'), $login->failure->get());
        $this->assertCount(1, $docker->removedContainers);
        $this->assertNull(Account::query()->find($login->id));
    }

    public function test_a_login_whose_job_fails_is_failed_with_a_reason_its_page_shows(): void
    {
        $this->accountsRoot();

        $login = $this->startedLogin(new CodexAccountProvider());

        new RunAccountLogin($login->id)->failed();

        $login->refresh();

        $this->assertSame(AccountLoginStatus::Failed, $login->status);
        $this->assertSame(__('core.engine.drivers.accounts.jobs.run_login.failed'), $login->failure->get());
    }

    public function test_a_login_whose_watch_breaks_off_leaves_no_container_that_waits_for_a_code(): void
    {
        $this->accountsRoot();

        $docker = new SeenDocker();
        $login = $this->startedLogin(new CodexAccountProvider());

        $this->app->instance(DockerService::class, $docker);

        new WatchAccountLogin($login->id, 'container-1', now()->addMinutes(15)->getTimestamp())->failed();

        $this->assertSame(['container-1'], $docker->removedContainers);
        $this->assertSame(AccountLoginStatus::Failed, $login->refresh()->status);
    }

    public function test_a_login_job_runs_long_enough_to_build_an_image(): void
    {
        $this->assertSame(1800, new RunAccountLogin('login')->timeout);
    }

    public function test_a_login_says_docker_for_agents_is_away_and_goes_on_once_it_answers(): void
    {
        $this->accountsRoot();

        $docker = $this->dockerPlaying('claude-setup-token.txt');
        $login = $this->startedLogin(new ClaudeAccountProvider());

        $this->app->make(DriverImageResolver::class)->renewProviderImage($login->provider);

        $docker->isAway = true;

        $this->app->make(Dispatcher::class)->dispatchNow(new RunAccountLogin($login->id));

        $this->assertSame(AccountLoginWait::Docker, $login->refresh()->waits_for->get());
        $this->assertSame(AccountLoginStatus::Starting, $login->status);
        Queue::assertPushed(RunAccountLogin::class, 2);
        Queue::assertNotPushed(WatchAccountLogin::class);

        $docker->isAway = false;

        $this->app->make(Dispatcher::class)->dispatchNow(new RunAccountLogin($login->id));

        $this->assertTrue($login->refresh()->waits_for->isEmpty());
        Queue::assertPushed(WatchAccountLogin::class);
    }

    public function test_a_login_ends_with_a_reason_when_docker_for_agents_stays_away(): void
    {
        $this->accountsRoot();

        $docker = $this->dockerPlaying('claude-setup-token.txt');
        $login = $this->startedLogin(new ClaudeAccountProvider());

        $docker->isAway = true;

        $this->travel(16)->minutes();

        $this->app->make(Dispatcher::class)->dispatchNow(new RunAccountLogin($login->id));

        $this->assertSame(AccountLoginStatus::Failed, $login->refresh()->status);
        $this->assertSame(__('core.engine.drivers.accounts.jobs.run_login.docker_away'), $login->failure->get());
        Queue::assertPushed(RunAccountLogin::class, 1);
    }

    public function test_a_login_whose_image_is_not_built_says_it_is_being_prepared(): void
    {
        $this->accountsRoot();

        $seen = [];
        $login = null;

        $docker = new SeenDocker(new Some(function () use (&$seen, &$login): void {
            $seen[] = $login->refresh()->waits_for->getOrElse(null);
        }));

        $this->app->instance(DockerService::class, $docker);
        $this->app->instance(LockedFileSource::class, new SeenFileSource());

        $login = $this->startedLogin(new ClaudeAccountProvider());

        $this->app->make(Dispatcher::class)->dispatchNow(new RunAccountLogin($login->id));

        $this->assertSame([], $seen);
        $this->assertSame(AccountLoginWait::Image, $login->refresh()->waits_for->get());
        Queue::assertPushed(PrepareProviderImage::class);
    }

    /**
     * A fake Codex login file whose identity token names the email.
     */
    private static function codexLoginFor(string $email): string
    {
        $claims = rtrim(strtr(base64_encode((string) json_encode(['email' => $email])), '+/', '-_'), '=');

        return (string) json_encode(['tokens' => [
            'access_token' => 'fake',
            'id_token' => "fake.{$claims}.fake",
        ]]);
    }

    /**
     * A Docker whose containers print the recorded login output.
     */
    private function dockerPlaying(string $recording): SeenDocker
    {
        $docker = new SeenDocker();

        $docker->output = (string) file_get_contents(base_path("tests/Recordings/Accounts/{$recording}"));

        $this->app->instance(DockerService::class, $docker);
        $this->app->instance(LockedFileSource::class, new SeenFileSource());

        return $docker;
    }

    /**
     * A login of the provider, started with its job held back.
     */
    private function startedLogin(AccountProvider $provider): AccountLogin
    {
        Queue::fake();

        $data = StartAccountLoginData::new($provider);

        $this->actor();

        $started = $this->dispatch(new StartAccountLoginCommand($data));

        Queue::assertPushed(RunAccountLogin::class);
        $this->assertInstanceOf(AccountLoginResource::class, $started);

        return AccountLogin::query()->findOrFail($started->id);
    }

    /**
     * Runs the login's job.
     */
    private function runLogin(AccountLogin $login): void
    {
        $this->app->make(DriverImageResolver::class)->renewProviderImage($login->provider);
        $queue = $this->app->make(Contracts\Queue\Queue::class);
        $launcher = $this->app->make(LoginLauncher::class);

        $this->app->call([new RunAccountLogin($login->id), 'handle']);

        Queue::assertPushed(WatchAccountLogin::class, function (
            WatchAccountLogin $watch,
        ) use ($launcher, $queue): bool {
            $watch->handle($launcher, $this->app->make(CommandBus::class), $queue);

            return true;
        });
    }

    /**
     * A fresh accounts folder for the test.
     */
    private function accountsRoot(): string
    {
        $root = storage_path('framework/testing/accounts-'.uniqid());

        config(['journal.accounts.root' => $root]);

        return $root;
    }
}
