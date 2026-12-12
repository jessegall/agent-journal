<?php

declare(strict_types=1);

namespace EngineTests;

use App\Engine\Drivers\Accounts\Commands\ShowAccountLoginChallenge\ShowAccountLoginChallengeCommand;
use App\Engine\Drivers\Accounts\Commands\StartAccountLogin\StartAccountLoginCommand;
use App\Engine\Drivers\Accounts\Commands\SubmitAccountLoginCode\SubmitAccountLoginCodeCommand;
use App\Engine\Drivers\Accounts\Data\LoginChallengeData;
use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Providers\ClaudeAccountProvider;
use App\Engine\Drivers\Accounts\Providers\CodexAccountProvider;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\Queue;
use PhpOption\None;

#[EngineTest(SubmitAccountLoginCodeCommand::class)]
final class SubmitAccountLoginCodeTest extends EngineTestCase
{
    public function test_a_waiting_claude_login_gets_the_pasted_code(): void
    {
        $root = storage_path('framework/testing/accounts-'.uniqid());
        config(['journal.accounts.root' => $root]);
        $login = $this->startedLogin(new ClaudeAccountProvider());
        $challenge = new LoginChallengeData('https://claude.ai/oauth/authorize?z-FAKE', None::create());
        $this->dispatch(new ShowAccountLoginChallengeCommand($login->id, $challenge));

        $this->dispatch(new SubmitAccountLoginCodeCommand($login->id, ' fake-code '));

        $this->assertSame('fake-code', file_get_contents("{$root}/logins/{$login->id}/reply/code"));
    }

    public function test_a_login_that_waits_for_no_code_refuses_one(): void
    {
        $login = $this->startedLogin(new CodexAccountProvider());

        $this->expectException(AccountRefused::class);
        $this->dispatch(new SubmitAccountLoginCodeCommand($login->id, 'fake-code'));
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
