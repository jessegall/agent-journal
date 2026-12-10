<?php

declare(strict_types=1);

namespace Tests\Deprecated\Docker;

use App\Deprecated\Accounts\AccountLoginService;
use App\Deprecated\Accounts\AccountSignInService;
use App\Deprecated\Accounts\Commands\CleanSignIn\CleanSignInCommand;
use App\Deprecated\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Deprecated\Accounts\Commands\SubmitSignInCode\SubmitSignInCodeCommand;
use App\Deprecated\Accounts\Commands\WatchSignIn\WatchSignInCommand;
use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Accounts\Enums\SignInStatus;
use App\Deprecated\Accounts\Models\Account;
use App\Deprecated\Accounts\Models\SignInAttempt;
use App\Engine\Docker\Contracts\DockerService;
use App\Deprecated\Drivers\AgentImageService;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Drivers\DriverService;
use App\Deprecated\Resolvers\Accounts\SignInAttemptResolver;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\RequestInterface;
use Tests\Deprecated\Docker\Fixtures\TestBrowserSignIn;
use Tests\Deprecated\Docker\Fixtures\TestDriver;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Tests\Deprecated\TestCase;

/**
 * A browser sign-in runs the driver's login in a container on the agent daemon: its page and code show, the code the
 * user pastes back reaches the login, and the login it saves becomes a new account's and outlives the cleanup.
 */
#[TimeLimit(seconds: 600, reason: 'The test prepares the driver image before the sign-in starts.')]
final class AccountSignInServiceTest extends TestCase
{
    use RefreshHookDatabase;

    private const string LOGIN = 'journal-test-sign-in-login';

    /**
     * How often a sign-in is looked at before the test gives up on it.
     */
    private const int LOOK_LIMIT = 300;

    private string|null $attemptId = null;

    /** @var list<string> */
    private array $dockerPaths = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['journal.drivers' => [...config('journal.drivers'), TestDriver::class]]);
        $this->app->forgetInstance(DriverService::class);
        // The sign-in's login runs on the real agent daemon, which is reached over its socket.
        Http::allowStrayRequests(['http://docker/*']);
        Queue::fake();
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
            $this->journal->asOwner(
                new StartSignInCommand(DriverKey::fromString('test-driver'), SignInMethod::OAuth),
            )->get()->id,
        )->resolve();

        $driver = $this->app->make(TestDriver::class);
        $image = $this->app->make(AgentImageService::class)->prepare($driver);
        $this->app->make(DockerService::class)->buildImage($image);
        Http::globalRequestMiddleware($this->rememberDockerPath(...));

        $signIns = $this->app->make(AccountSignInService::class);
        $container = $signIns->prepareContainer($attempt->id);
        $this->assertNotNull($container);
        $this->assertContains('/images/'.$image->name().'/json', $this->dockerPaths);
        $this->assertNotContains('/build', $this->dockerPaths);
        $this->assertSame($container, $signIns->prepareContainer($attempt->id));
        $this->journal->asSystem(new WatchSignInCommand($attempt->id, $container));
        $attempt->refresh();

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
        $this->journal->asSystem(new CleanSignInCommand($attempt->id), 'sign-in cleanup');
        $this->journal->asSystem(new CleanSignInCommand($attempt->id), 'sign-in cleanup');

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
            $login = $this->app->make(AccountSignInService::class)->prepareContainer($attempt->id);
            $this->journal->asSystem(new WatchSignInCommand($attempt->id, $login));
            $attempt->refresh();
            usleep(200_000);
        }
    }
}
