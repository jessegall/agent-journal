<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Accounts;

use App\Deprecated\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Accounts\Enums\SignInStatus;
use App\Deprecated\Accounts\Exceptions\SignInRefused;
use App\Deprecated\Accounts\Jobs\WatchSignIn;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Resolvers\Accounts\SignInAttemptResolver;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The owner starts a sign-in for a new account: a pasted one waits for its secret, a browser one is watched while its
 * login runs, and a method the driver lacks is refused.
 */
#[TestsCommand(StartSignInCommand::class)]
final class StartSignInTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
        Queue::fake();
    }

    public function test_a_pasted_sign_in_waits_for_its_secret_and_is_not_watched(): void
    {
        $attemptId = $this->journal->asOwner(new StartSignInCommand(DriverKey::fromString('claude'), SignInMethod::ProviderToken))->get()->id;

        $attempt = SignInAttemptResolver::one($attemptId)->resolve();
        $this->assertSame(SignInStatus::Waiting, $attempt->status);
        $this->assertNull($attempt->account_id);
        Queue::assertNotPushed(WatchSignIn::class);
    }

    public function test_a_browser_sign_in_starts_and_is_watched(): void
    {
        $attemptId = $this->journal->asOwner(new StartSignInCommand(DriverKey::fromString('codex'), SignInMethod::OAuth))->get()->id;

        $this->assertSame(SignInStatus::Starting, SignInAttemptResolver::one($attemptId)->resolve()->status);
        Queue::assertPushed(WatchSignIn::class);
    }

    public function test_a_second_start_of_the_same_sign_in_joins_the_one_that_runs(): void
    {
        $first = $this->journal->asOwner(new StartSignInCommand(DriverKey::fromString('codex'), SignInMethod::OAuth))->get()->id;

        $this->assertSame($first, $this->journal->asOwner(new StartSignInCommand(DriverKey::fromString('codex'), SignInMethod::OAuth))->get()->id);
        Queue::assertPushed(WatchSignIn::class, 1);
    }

    public function test_a_method_the_driver_lacks_is_refused(): void
    {
        $this->expectException(SignInRefused::class);

        $this->journal->asOwner(new StartSignInCommand(DriverKey::fromString('codex'), SignInMethod::ProviderToken));
    }
}
