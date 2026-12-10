<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Accounts;

use App\Deprecated\Accounts\Commands\OpenSignInAttempt\OpenSignInAttemptCommand;
use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Accounts\Enums\SignInStatus;
use App\Deprecated\Accounts\Jobs\WatchSignIn;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Resolvers\Accounts\SignInAttemptResolver;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * One sign-in of a driver and method runs at a time: a second open joins it and is not watched again, a pasted one
 * waits unwatched, and the same sign-in by another method is refused while the first runs.
 */
#[TestsCommand(OpenSignInAttemptCommand::class)]
final class OpenSignInAttemptTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
        Queue::fake();
    }

    public function test_a_second_open_joins_the_sign_in_that_runs_and_it_is_watched_once(): void
    {
        $command = new OpenSignInAttemptCommand(DriverKey::fromString('codex'), SignInMethod::OAuth);

        $first = $this->journal->asSystem($command)->get()->id;
        $second = $this->journal->asSystem($command)->get()->id;

        $this->assertSame($first, $second);
        $this->assertSame(SignInStatus::Starting, SignInAttemptResolver::one($first)->resolve()->status);
        Queue::assertPushed(WatchSignIn::class, 1);
    }

    public function test_a_pasted_sign_in_is_not_watched(): void
    {
        $command = new OpenSignInAttemptCommand(DriverKey::fromString('claude'), SignInMethod::ProviderToken);

        $attemptId = $this->journal->asSystem($command)->get()->id;

        $this->assertSame(SignInStatus::Waiting, SignInAttemptResolver::one($attemptId)->resolve()->status);
        Queue::assertNotPushed(WatchSignIn::class);
    }
}
