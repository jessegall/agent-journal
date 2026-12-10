<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Accounts;

use App\Deprecated\Accounts\Commands\CancelSignIn\CancelSignInCommand;
use App\Deprecated\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Deprecated\Accounts\Commands\WatchSignIn\WatchSignInCommand;
use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The driver worker looks at a sign-in once and answers whether it still needs watching: a pasted sign-in runs no
 * login and an ended one is done. The Docker suite watches a browser sign-in's login from start to end.
 */
#[TestsCommand(WatchSignInCommand::class)]
final class WatchSignInTest extends TestCase
{
    use RefreshHookDatabase;
    use UsesTemporaryRootFolders;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useTemporaryFolderFor(RootFolder::Accounts);
        $this->journal->owner();
        Queue::fake();
    }

    public function test_a_pasted_sign_in_needs_no_watching(): void
    {
        $attemptId = $this->journal->asOwner(
            new StartSignInCommand(DriverKey::fromString('claude'), SignInMethod::ProviderToken),
        )->get()->id;

        $this->assertFalse($this->watch($attemptId));
    }

    public function test_an_ended_sign_in_needs_no_watching(): void
    {
        $attemptId = $this->journal->asOwner(
            new StartSignInCommand(DriverKey::fromString('codex'), SignInMethod::OAuth),
        )->get()->id;
        $this->journal->asOwner(new CancelSignInCommand($attemptId));

        $this->assertFalse($this->watch($attemptId));
    }

    private function watch(string $attemptId): bool
    {
        return $this->journal->asSystem(new WatchSignInCommand($attemptId),
            'sign-in watch',
        )->get();
    }
}
