<?php

declare(strict_types=1);

namespace Tests\Commands\Accounts;

use App\Accounts\Commands\CancelSignIn\CancelSignInCommand;
use App\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Accounts\Commands\WatchSignIn\WatchSignInCommand;
use App\Accounts\Enums\SignInMethod;
use App\Bus\Enums\CommandEntry;
use App\Drivers\DriverKey;
use App\Support\Files\Enums\RootFolder;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Files\UsesTemporaryRootFolders;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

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

        config(['routines.enabled' => true, 'journal.accounts.agent_user' => posix_geteuid()]);

        $this->useTemporaryFolderFor(RootFolder::Accounts);
        $this->journal->owner();
        Queue::fake();
    }

    public function test_a_pasted_sign_in_needs_no_watching(): void
    {
        $attemptId = $this->journal->asOwner(new StartSignInCommand(DriverKey::fromString('claude'), SignInMethod::ProviderToken))->get()->id;

        $this->assertFalse($this->watch($attemptId));
    }

    public function test_an_ended_sign_in_needs_no_watching(): void
    {
        $attemptId = $this->journal->asOwner(new StartSignInCommand(DriverKey::fromString('codex'), SignInMethod::OAuth))->get()->id;
        $this->journal->asOwner(new CancelSignInCommand($attemptId));

        $this->assertFalse($this->watch($attemptId));
    }

    private function watch(string $attemptId): bool
    {
        return $this->journal->runAtTrustedEntry(
            CommandEntry::DriverWorker,
            'sign-in watch',
            new WatchSignInCommand($attemptId),
        )->get();
    }
}
