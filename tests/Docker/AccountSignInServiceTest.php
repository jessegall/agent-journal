<?php

declare(strict_types=1);

namespace Tests\Docker;

use App\Accounts\AccountLoginService;
use App\Accounts\AccountSignInService;
use App\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Accounts\Commands\SubmitSignInCode\SubmitSignInCodeCommand;
use App\Accounts\Enums\SignInMethod;
use App\Accounts\Enums\SignInStatus;
use App\Accounts\Jobs\WatchSignIn;
use App\Accounts\Models\Account;
use App\Accounts\Models\SignInAttempt;
use App\Bus\Routines\RoutineRunner;
use App\Docker\Contracts\DockerApi;
use App\Drivers\AgentImageService;
use App\Drivers\DriverKey;
use App\Drivers\DriverService;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\RequestInterface;
use Tests\Docker\Fixtures\TestBrowserSignIn;
use Tests\Docker\Fixtures\TestDriver;
use Tests\Support\CommitsHookRecords;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\TestCase;

/**
 * A browser sign-in runs the driver's login in a container on the agent daemon: its page and code show, the code the
 * user pastes back reaches the login, and the login it saves becomes a new account's and outlives the cleanup.
 */
#[TimeLimit(seconds: 600, reason: 'The test prepares the driver image before the sign-in starts.')]
final class AccountSignInServiceTest extends TestCase
{
    use CommitsHookRecords;

    private const string LOGIN = 'journal-test-sign-in-login';

    /**
     * How often a sign-in is looked at before the test gives up on it.
     */
    private const int LOOK_LIMIT = 300;

    private string|null $attemptId = null;

    /** @var list<string> */
    private array $dockerPaths = [];

    protected const array TABLES = [
        'sign_in_attempts',
        'workflows',
        'workflow_history',
        'routine_updates',
        'routine_attempts',
        'routine_command_receipts',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        config(['journal.drivers' => [...config('journal.drivers'), TestDriver::class]]);
        $this->app->forgetInstance(DriverService::class);
        // The sign-in's login runs on the real agent daemon, which is reached over its socket.
        Http::allowStrayRequests(['http://docker/*']);
        Queue::fake();
        config([
            'routines.enabled' => true,
            'journal.accounts.agent_user' => 10001,
            'journal.docker.installation_id' => '1c26762a-ca48-4225-a551-382bbe8918c8',
            'journal.docker.daemon_id' => $this->app->make(DockerApi::class)->daemonId(),
        ]);
    }

    protected function tearDown(): void
    {
        if ($this->attemptId !== null) {
            $this->app->make(AccountLoginService::class)->discardGeneration($this->attemptId);
        }

        parent::tearDown();
    }

    #[Test]
    public function the_pasted_code_reaches_the_login_and_its_saved_login_becomes_the_new_accounts_and_outlives_the_cleanup(): void
    {
        $this->journal->owner();
        $attempt = SignInAttemptResolver::one(
            $this->journal->asOwner(new StartSignInCommand(DriverKey::fromString('test-driver'), SignInMethod::OAuth))->get()->id,
        )->resolve();

        $driver = $this->app->make(TestDriver::class);
        $image = $this->app->make(AgentImageService::class)->prepare($driver);
        $this->app->make(DockerApi::class)->buildImage($image);
        Http::globalRequestMiddleware($this->rememberDockerPath(...));

        $run = $attempt->container_run_id;
        $this->assertNotNull($run);
        $runner = $this->app->make(RoutineRunner::class);
        $runner->resume($run);
        $container = $attempt->refresh()->container_id;
        $this->assertNotNull($container);
        $this->assertContains('/images/'.$image->name().'/json', $this->dockerPaths);
        $this->assertNotContains('/build', $this->dockerPaths);
        $runner->resume($run);
        $this->assertSame($container, $attempt->refresh()->container_id);

        $this->watchWhile($attempt, fn () => $attempt->status === SignInStatus::Starting);
        $this->assertSame([TestBrowserSignIn::ADDRESS, TestBrowserSignIn::CODE], [$attempt->address, $attempt->code]);

        $this->journal->asOwner(new SubmitSignInCodeCommand($attempt->id, self::LOGIN));
        $this->watchWhile($attempt, fn () => $attempt->refresh()->isLive());

        $this->assertSame(SignInStatus::Complete, $attempt->status);
        $this->attemptId = $attempt->id;
        $account = Account::query()->findOrFail($attempt->result_account_id);
        $folder = FilePath::in(RootFolder::Accounts, $account->login_folder);
        $file = basename($this->app->make(TestDriver::class)->credentialsFile());
        $this->journal->asGuest();
        $this->app->make(AccountSignInService::class)->cleanup($attempt->id);
        $this->app->make(AccountSignInService::class)->cleanup($attempt->id);

        $this->assertSame(self::LOGIN, $this->app->make(FileService::class)->read($folder->child($file)));
    }

    private function rememberDockerPath(RequestInterface $request): RequestInterface
    {
        $this->dockerPaths[] = $request->getUri()->getPath();

        return $request;
    }

    /**
     * Looks at the sign-in, as its watch job does, as long as the condition holds.
     *
     * @param  callable(): bool  $holds
     */
    private function watchWhile(SignInAttempt $attempt, callable $holds): void
    {
        for ($look = 0; $look < self::LOOK_LIMIT && $holds(); $look++) {
            $watch = new WatchSignIn($attempt->id);
            $this->app->call([$watch, 'handle']);
            $this->app->make(RoutineRunner::class)->resume($attempt->container_run_id);
            $attempt->refresh();
            usleep(200_000);
        }
    }
}
