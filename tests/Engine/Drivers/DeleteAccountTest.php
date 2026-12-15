<?php

declare(strict_types=1);

namespace Tests\Engine\Drivers;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Accounts\Commands\DeleteAccount\DeleteAccountCommand;
use App\Engine\Drivers\Accounts\Events\AccountDeleted;
use App\Engine\Drivers\Accounts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;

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
}
