<?php

declare(strict_types=1);

namespace Tests\Commands\Accounts;

use App\Accounts\Commands\CancelSignIn\CancelSignInCommand;
use App\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Accounts\Commands\SubmitSignInCode\SubmitSignInCodeCommand;
use App\Accounts\Enums\SignInMethod;
use App\Accounts\Enums\SignInStatus;
use App\Drivers\DriverKey;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Support\Files\Enums\RootFolder;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Files\UsesTemporaryRootFolders;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner gives a running sign-in up; a sign-in that already ended stays as it ended.
 */
#[TestsCommand(CancelSignInCommand::class)]
final class CancelSignInTest extends TestCase
{
    use RefreshHookDatabase;
    use UsesTemporaryRootFolders;

    protected function setUp(): void
    {
        parent::setUp();

        config(['routines.enabled' => true, 'journal.accounts.agent_user' => posix_geteuid()]);

        $this->useTemporaryFolderFor(RootFolder::Accounts);
        $this->journal->owner();
    }

    public function test_a_waiting_sign_in_is_cancelled(): void
    {
        $attemptId = $this->journal->asOwner(new StartSignInCommand(DriverKey::fromString('claude'), SignInMethod::ProviderToken))->get()->id;

        $this->journal->asOwner(new CancelSignInCommand($attemptId));

        $this->assertSame(SignInStatus::Cancelled, SignInAttemptResolver::one($attemptId)->resolve()->status);
    }

    public function test_a_finished_sign_in_stays_finished(): void
    {
        $attemptId = $this->journal->asOwner(new StartSignInCommand(DriverKey::fromString('claude'), SignInMethod::ProviderToken))->get()->id;
        $this->journal->asOwner(new SubmitSignInCodeCommand($attemptId, 'fake-setup-token'));

        $this->journal->asOwner(new CancelSignInCommand($attemptId));

        $this->assertSame(SignInStatus::Complete, SignInAttemptResolver::one($attemptId)->resolve()->status);
    }
}
