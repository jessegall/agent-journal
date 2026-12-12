<?php

declare(strict_types=1);

namespace EngineTests;

use App\Engine\Drivers\Accounts\Commands\ShowAccountLoginChallenge\ShowAccountLoginChallengeCommand;
use App\Engine\Drivers\Accounts\Commands\StartAccountLogin\StartAccountLoginCommand;
use App\Engine\Drivers\Accounts\Data\LoginChallengeData;
use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;
use App\Engine\Drivers\Accounts\Enums\AccountLoginStatus;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Providers\CodexAccountProvider;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\Queue;
use PhpOption\Some;

#[EngineTest(ShowAccountLoginChallengeCommand::class)]
final class ShowAccountLoginChallengeTest extends EngineTestCase
{
    public function test_the_login_waits_with_what_it_asks(): void
    {
        $login = $this->startedLogin(new CodexAccountProvider());
        $challenge = new LoginChallengeData('https://auth.openai.com/codex/device', new Some('FAKE-CODE1'));

        $this->dispatch(new ShowAccountLoginChallengeCommand($login->id, $challenge));

        $login->refresh();
        $this->assertSame(AccountLoginStatus::Waiting, $login->status);
        $this->assertSame('FAKE-CODE1', $login->challenge_code->get());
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
