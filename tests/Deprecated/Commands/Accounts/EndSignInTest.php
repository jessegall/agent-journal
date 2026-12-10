<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Accounts;

use App\Deprecated\Accounts\Commands\EndSignIn\EndSignInCommand;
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
 * A sign-in ends without signing in, with the status and reason the user is shown.
 */
#[TestsCommand(EndSignInCommand::class)]
final class EndSignInTest extends TestCase
{
    use RefreshHookDatabase;
    use UsesTemporaryRootFolders;

    private const string REASON = 'The login exited.';

    public function test_the_sign_in_ends_with_its_status_and_reason(): void
    {
        $this->useTemporaryFolderFor(RootFolder::Accounts);
        $start = new StartSignInCommand(DriverKey::fromString('claude'), SignInMethod::ProviderToken);
        $attemptId = $this->journal->owner()->asOwner($start)->get()->id;

        $this->journal->asSystem(new EndSignInCommand($attemptId, SignInStatus::Failed, self::REASON));

        $attempt = SignInAttemptResolver::one($attemptId)->resolve();
        $this->assertSame([SignInStatus::Failed, self::REASON], [$attempt->status, $attempt->refusal]);
    }
}
