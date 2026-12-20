<?php

declare(strict_types=1);

namespace Tests\Engine\Drivers;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Accounts\Commands\DeleteAccount\DeleteAccountCommand;
use App\Engine\Drivers\Accounts\Events\AccountDeleted;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Filesystem\Filesystem;
use Override;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DeleteAccountCommand::class)]
final class DeleteAccountTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_account_and_its_login_file_are_deleted(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');
        $logins = $this->app->make(LoginFileWriter::class);

        $this->assertTrue($logins->hasLogin($accountId, new CodexAccountProvider()));

        $this->recordEvents();

        $this->dispatch(new DeleteAccountCommand($accountId));

        $this->assertFalse(Account::query()->whereKey($accountId)->exists());
        $this->assertFalse($logins->hasLogin($accountId, new CodexAccountProvider()));
        $this->assertRaised(AccountDeleted::class);
    }

    public function test_an_account_stays_when_its_login_file_cannot_be_removed(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');

        $this->app->instance(Filesystem::class, new class extends Filesystem
        {
            #[Override]
            public function delete($paths): bool
            {
                return false;
            }
        });

        $this->assertThrows(fn () => $this->dispatch(new DeleteAccountCommand($accountId)), AccountRefused::class);
        $this->assertTrue(Account::query()->whereKey($accountId)->exists());
    }
}
