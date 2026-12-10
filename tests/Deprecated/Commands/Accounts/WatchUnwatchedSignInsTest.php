<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Accounts;

use App\Deprecated\Accounts\Commands\OpenSignInAttempt\OpenSignInAttemptCommand;
use App\Deprecated\Accounts\Commands\WatchUnwatchedSignIns\WatchUnwatchedSignInsCommand;
use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Accounts\Jobs\WatchSignIn;
use App\Deprecated\Drivers\DriverKey;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A live sign-in no one has seen for a minute is watched again; one seen within the minute is left to its watch.
 */
#[TestsCommand(WatchUnwatchedSignInsCommand::class)]
final class WatchUnwatchedSignInsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_live_sign_in_no_one_has_seen_for_a_minute_is_watched_again(): void
    {
        Queue::fake();
        $this->journal->owner();
        $opened = new OpenSignInAttemptCommand(DriverKey::fromString('codex'), SignInMethod::OAuth);
        $attemptId = $this->journal->asSystem($opened)->get()->id;

        $this->journal->asSystem(new WatchUnwatchedSignInsCommand(), 'sign-in watch');

        Queue::assertPushed(WatchSignIn::class, 1);

        $this->travel(2)->minutes();
        $this->journal->asSystem(new WatchUnwatchedSignInsCommand(), 'sign-in watch');

        Queue::assertPushed(WatchSignIn::class, static fn (WatchSignIn $watch) => $watch->attemptId === $attemptId);
        Queue::assertPushed(WatchSignIn::class, 2);
    }
}
