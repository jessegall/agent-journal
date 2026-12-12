<?php

declare(strict_types=1);

namespace EngineTests;

use App\Engine\Drivers\Accounts\Commands\FinishAccountLogin\FinishAccountLoginCommand;
use App\Engine\Drivers\Accounts\Commands\StartAccountLogin\StartAccountLoginCommand;
use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;
use App\Engine\Drivers\Accounts\Enums\AccountLoginStatus;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Providers\CodexAccountProvider;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\Queue;

#[EngineTest(FinishAccountLoginCommand::class)]
final class FinishAccountLoginTest extends EngineTestCase
{
    public function test_a_login_without_its_file_fails_and_an_ended_login_takes_no_more(): void
    {
        $login = $this->startedLogin(new CodexAccountProvider());

        $this->dispatch(new FinishAccountLoginCommand($login->id, false, 'Cancelled.'));

        $login->refresh();
        $this->assertSame([AccountLoginStatus::Failed, 'Cancelled.'], [$login->status, $login->failure->get()]);
        $this->expectException(AccountRefused::class);
        $this->dispatch(new FinishAccountLoginCommand($login->id, false, 'Again.'));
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
