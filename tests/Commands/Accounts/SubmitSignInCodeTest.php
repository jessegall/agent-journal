<?php

declare(strict_types=1);

namespace Tests\Commands\Accounts;

use App\Accounts\Commands\SignInAgain\SignInAgainCommand;
use App\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Accounts\Commands\SubmitSignInCode\SubmitSignInCodeCommand;
use App\Accounts\Enums\SignInMethod;
use App\Accounts\Enums\SignInStatus;
use App\Accounts\Exceptions\SignInRefused;
use App\Accounts\Models\Account;
use App\Drivers\DriverKey;
use App\Drivers\DriverService;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Files\UsesTemporaryRootFolders;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A pasted secret signs the account in at once and writes its login into the account's folder; an answer to a
 * sign-in that no longer waits is refused.
 */
#[TestsCommand(SubmitSignInCodeCommand::class)]
final class SubmitSignInCodeTest extends TestCase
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

    public function test_a_pasted_secret_adds_a_signed_in_account_with_its_login(): void
    {
        $attemptId = $this->journal->asOwner(new StartSignInCommand(DriverKey::fromString('claude'), SignInMethod::ProviderToken))->get()->id;

        $this->journal->asOwner(new SubmitSignInCodeCommand($attemptId, 'fake-setup-token'));

        $attempt = SignInAttemptResolver::one($attemptId)->resolve();
        $this->assertSame(SignInStatus::Complete, $attempt->status);
        $account = Account::query()->findOrFail($attempt->result_account_id);
        $this->assertSame(SignInMethod::ProviderToken, $account->sign_in_method);
        $this->assertTrue($this->hasLogin($account));
    }

    public function test_signing_in_again_keeps_the_account_and_renews_its_login(): void
    {
        $account = $this->journal->createAccount('Work');
        $attemptId = $this->journal->asOwner(new SignInAgainCommand($account->id))->get()->id;

        $this->journal->asOwner(new SubmitSignInCodeCommand($attemptId, 'fake-setup-token'));

        $this->assertSame($account->id, SignInAttemptResolver::one($attemptId)->resolve()->result_account_id);
        $this->assertSame(1, Account::query()->count());
        $this->assertTrue($this->hasLogin($account->refresh()));
    }

    public function test_an_reply_to_a_sign_in_that_no_longer_waits_is_refused(): void
    {
        $attemptId = $this->journal->asOwner(new StartSignInCommand(DriverKey::fromString('claude'), SignInMethod::ProviderToken))->get()->id;
        $this->journal->asOwner(new SubmitSignInCodeCommand($attemptId, 'fake-setup-token'));

        $this->expectException(SignInRefused::class);

        $this->journal->asOwner(new SubmitSignInCodeCommand($attemptId, 'fake-setup-token'));
    }

    private function hasLogin(Account $account): bool
    {
        $file = basename($this->app->make(DriverService::class)->get($account->driver)->credentialsFile());

        $folder = FilePath::in(RootFolder::Accounts, $account->login_folder);

        return $this->app->make(FileService::class)->exists($folder->child($file));
    }
}
