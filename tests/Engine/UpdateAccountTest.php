<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Drivers\Accounts\Commands\UpdateAccount\UpdateAccountCommand;
use App\Engine\Drivers\Accounts\Data\UpdateAccountData;
use App\Engine\Drivers\Accounts\Events\AccountUpdated;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Enums\DeliveryMethod;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;

#[CommandTest(UpdateAccountCommand::class)]
final class UpdateAccountTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_account_gets_the_name_it_is_given(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');

        $this->recordEvents();

        $this->dispatch(new UpdateAccountCommand($accountId, UpdateAccountData::new('  Home  ')));

        $this->assertSame('Home', Account::query()->findOrFail($accountId)->label);
        $this->assertRaised(AccountUpdated::class);
    }

    public function test_an_account_keeps_a_way_to_wake_its_program_that_the_program_offers(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');

        $this->dispatch(
            new UpdateAccountCommand($accountId, UpdateAccountData::fromDeliveryMethod(DeliveryMethod::Typing)),
        );

        $this->assertSame(DeliveryMethod::Typing, Account::query()->findOrFail($accountId)->delivery_method->get());
    }

    public function test_a_way_to_wake_that_the_program_does_not_offer_is_refused(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');

        $this->expectException(AccountRefused::class);

        $this->dispatch(
            new UpdateAccountCommand($accountId, UpdateAccountData::fromDeliveryMethod(DeliveryMethod::Channel)),
        );
    }
}
