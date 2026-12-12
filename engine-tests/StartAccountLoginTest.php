<?php

declare(strict_types=1);

namespace EngineTests;

use App\Engine\Drivers\Accounts\Commands\StartAccountLogin\StartAccountLoginCommand;
use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;
use App\Engine\Drivers\Accounts\Enums\AccountLoginStatus;
use App\Engine\Drivers\Accounts\Jobs\RunAccountLogin;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Providers\ClaudeAccountProvider;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\Queue;

#[EngineTest(StartAccountLoginCommand::class)]
final class StartAccountLoginTest extends EngineTestCase
{
    public function test_a_login_starts_and_its_program_is_run(): void
    {
        $login = $this->startedLogin(new ClaudeAccountProvider());

        $this->assertSame([AccountLoginStatus::Starting, 'Work'], [$login->status, $login->label]);
        Queue::assertPushed(RunAccountLogin::class, fn (RunAccountLogin $job): bool => $job->loginId === $login->id);
    }

    /**
     * A login of the provider, started with its job held back.
     */
    private function startedLogin(AccountProvider $provider): AccountLogin
    {
        Queue::fake();
        $data = new StartAccountLoginData($provider, 'Work');
        $started = $this->dispatch(new StartAccountLoginCommand($this->actor()->getKey(), $data));

        return AccountLogin::query()->findOrFail($started->id);
    }
}
