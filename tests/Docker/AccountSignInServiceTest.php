<?php

declare(strict_types=1);

namespace Tests\Docker;

use App\Accounts\AccountLoginService;
use App\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Accounts\Commands\SubmitSignInCode\SubmitSignInCodeCommand;
use App\Accounts\Commands\WatchSignIn\WatchSignInCommand;
use App\Accounts\Enums\SignInMethod;
use App\Accounts\Enums\SignInStatus;
use App\Accounts\Models\SignInAttempt;
use App\Bus\Enums\CommandEntry;
use App\Drivers\DriverService;
use App\Support\Files\Contracts\Files;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Place;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Tests\Docker\Fixtures\TestBrowserSignIn;
use Tests\Docker\Fixtures\TestDriver;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\TestCase;

/**
 * A browser sign-in runs the driver's login in a container on the agent daemon: its page and code show, the code the
 * user pastes back reaches the login, and the login it saves becomes a new account's.
 */
#[TimeLimit(seconds: 600, reason: 'A first sign-in builds the driver image; later sign-ins reuse its cache.')]
final class AccountSignInServiceTest extends TestCase
{
    use RefreshHookDatabase;

    private const string LOGIN = 'journal-test-sign-in-login';

    /**
     * How often a sign-in is looked at before the test gives up on it.
     */
    private const int LOOK_LIMIT = 300;

    private string|null $accountId = null;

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
        if ($this->accountId !== null) {
            $this->app->make(AccountLoginService::class)->remove($this->accountId);
        }

        parent::tearDown();
    }

    #[Test]
    public function the_pasted_code_reaches_the_login_and_its_saved_login_becomes_the_new_accounts(): void
    {
        $this->journal->owner();
        $attempt = SignInAttempt::findById(
            $this->journal->asOwner(new StartSignInCommand('test-driver', SignInMethod::OAuth)),
        );

        $this->watchWhile($attempt, fn () => $attempt->status === SignInStatus::Starting);
        $this->assertSame([TestBrowserSignIn::ADDRESS, TestBrowserSignIn::CODE], [$attempt->address, $attempt->code]);

        $this->journal->asOwner(new SubmitSignInCodeCommand($attempt->id, self::LOGIN));
        $this->watchWhile($attempt, fn () => $attempt->refresh()->isLive());

        $this->assertSame(SignInStatus::Complete, $attempt->status);
        $this->accountId = $attempt->result_account_id;
        $login = FilePath::in(Place::Accounts, "{$this->accountId}/".basename($this->app->make(TestDriver::class)->credentialsFile()));
        $this->assertSame(self::LOGIN, $this->app->make(Files::class)->read($login));
    }

    /**
     * Looks at the sign-in, as its watch job does, as long as the condition holds.
     *
     * @param  callable(): bool  $holds
     */
    private function watchWhile(SignInAttempt $attempt, callable $holds): void
    {
        for ($look = 0; $look < self::LOOK_LIMIT && $holds(); $look++) {
            $this->journal->runAsJournal(CommandEntry::DriverWorker, 'sign-in watch', new WatchSignInCommand($attempt->id));
            $attempt->refresh();
            usleep(200_000);
        }
    }
}
