<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Accounts;

use App\Deprecated\Accounts\Commands\CancelSignIn\CancelSignInCommand;
use App\Deprecated\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Deprecated\Accounts\Commands\SubmitSignInCode\SubmitSignInCodeCommand;
use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Accounts\Enums\SignInStatus;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Resolvers\Accounts\SignInAttemptResolver;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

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
