<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Accounts\Commands\ShowAccountLoginChallenge\ShowAccountLoginChallengeCommand;
use App\Engine\Drivers\Accounts\Commands\StartAccountLogin\StartAccountLoginCommand;
use App\Engine\Drivers\Accounts\Data\LoginChallengeData;
use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;
use App\Engine\Drivers\Accounts\Enums\AccountLoginStatus;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\Queue;

#[CommandTest(ShowAccountLoginChallengeCommand::class)]
final class ShowAccountLoginChallengeTest extends EngineTestCase
{
    public function test_the_login_waits_with_what_it_requests(): void
    {
        $login = $this->startedLogin(new CodexAccountProvider());

        $challenge = LoginChallengeData::from([
            'url' => 'https://auth.openai.com/codex/device',
            'code' => 'FAKE-CODE1',
        ]);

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

        $data = StartAccountLoginData::from(['provider' => $provider]);

        $this->actor();

        $started = $this->dispatch(new StartAccountLoginCommand($data));

        return AccountLogin::query()->findOrFail($started->id);
    }
}
