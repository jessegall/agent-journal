<?php

declare(strict_types=1);

namespace Tests\Engine\Drivers;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Drivers\Accounts\Commands\CreateLocalAccount\CreateLocalAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateLocalAccountData;
use App\Engine\Drivers\Accounts\Events\AccountCreated;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Str;

#[CommandTest(CreateLocalAccountCommand::class)]
final class CreateLocalAccountTest extends EngineTestCase
{
    public function test_the_signed_in_actor_gets_a_local_account_for_the_program(): void
    {
        $actor = $this->actor();
        $accountId = (string) Str::ulid();

        $this->recordEvents();

        $this->dispatch(
            new CreateLocalAccountCommand(
                $accountId,
                CreateLocalAccountData::fromClaudeAccountProvider(new ClaudeAccountProvider()),
            ),
        );

        $account = Account::query()->findOrFail($accountId);

        $this->assertEquals(new ClaudeAccountProvider(), $account->provider);
        $this->assertSame($actor->actorId(), $account->actor_id->get());
        $this->assertRaised(AccountCreated::class);
    }
}
