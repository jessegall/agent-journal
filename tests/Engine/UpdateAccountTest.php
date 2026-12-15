<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Drivers\Accounts\Commands\UpdateAccount\UpdateAccountCommand;
use App\Engine\Drivers\Accounts\Data\UpdateAccountData;
use App\Engine\Drivers\Accounts\Events\AccountUpdated;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;

#[EngineTest(UpdateAccountCommand::class)]
final class UpdateAccountTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_account_gets_the_name_it_is_given(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');

        $this->recordEvents();

        $this->dispatch(new UpdateAccountCommand($accountId, UpdateAccountData::from(['label' => '  Home  '])));

        $this->assertSame('Home', Account::query()->findOrFail($accountId)->label);
        $this->assertRaised(AccountUpdated::class);
    }
}
