<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Accounts;

use App\Deprecated\Accounts\Commands\PublishSignIn\PublishSignInCommand;
use App\Deprecated\Accounts\Commands\StartSignIn\StartSignInCommand;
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
 * A sign-in for no saved account signs a new account in and completes with it.
 */
#[TestsCommand(PublishSignInCommand::class)]
final class PublishSignInTest extends TestCase
{
    use RefreshHookDatabase;
    use UsesTemporaryRootFolders;

    public function test_a_new_account_is_signed_in_and_the_sign_in_completes(): void
    {
        $this->useTemporaryFolderFor(RootFolder::Accounts);
        $start = new StartSignInCommand(DriverKey::fromString('claude'), SignInMethod::ProviderToken);
        $attemptId = $this->journal->owner()->asOwner($start)->get()->id;

        $this->journal->asSystem(new PublishSignInCommand($attemptId));

        $attempt = SignInAttemptResolver::one($attemptId)->resolve();
        $this->assertSame(SignInStatus::Complete, $attempt->status);
        $this->assertNotNull($attempt->result_account_id);
    }
}
