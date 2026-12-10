<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Accounts;

use App\Deprecated\Accounts\Commands\OpenTerminalAccount\OpenTerminalAccountCommand;
use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Accounts\Models\Account;
use App\Deprecated\Drivers\DriverKey;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A host's first terminal session makes the driver's terminal account labelled with the host; every later one finds
 * that account, and another host gets its own.
 */
#[TestsCommand(OpenTerminalAccountCommand::class)]
final class OpenTerminalAccountTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_host_gets_one_terminal_account_per_driver(): void
    {
        $this->journal->owner();
        $driver = DriverKey::fromString('claude');

        $first = $this->journal->asOwner(new OpenTerminalAccountCommand($driver, 'mac'))->get();
        $again = $this->journal->asOwner(new OpenTerminalAccountCommand($driver, 'mac'))->get();
        $other = $this->journal->asOwner(new OpenTerminalAccountCommand($driver, 'linux'))->get();

        $this->assertSame($first->id, $again->id);
        $this->assertNotSame($first->id, $other->id);
        $this->assertSame(SignInMethod::Terminal, Account::query()->findOrFail($first->id)->sign_in_method);
        $this->assertSame(2, Account::query()->count());
    }
}
