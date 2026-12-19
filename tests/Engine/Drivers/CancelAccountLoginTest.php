<?php

declare(strict_types=1);

namespace Tests\Engine\Drivers;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Drivers\Accounts\Commands\CancelAccountLogin\CancelAccountLoginCommand;
use App\Engine\Drivers\Accounts\Commands\StartAccountLogin\StartAccountLoginCommand;
use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;
use App\Engine\Drivers\Accounts\Enums\AccountLoginStatus;
use App\Engine\Drivers\Accounts\Events\AccountLoginChanged;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\Queue;

#[CommandTest(CancelAccountLoginCommand::class)]
final class CancelAccountLoginTest extends EngineTestCase
{
    public function test_a_running_sign_in_ends_as_cancelled(): void
    {
        Queue::fake();

        $this->actor();

        $started = $this->dispatch(
            new StartAccountLoginCommand(StartAccountLoginData::fromClaudeAccountProvider(new ClaudeAccountProvider())),
        );

        $this->recordEvents();

        $this->dispatch(new CancelAccountLoginCommand($started->id));

        $this->assertSame(AccountLoginStatus::Cancelled, AccountLogin::query()->findOrFail($started->id)->status);
        $this->assertRaised(AccountLoginChanged::class);
    }
}
