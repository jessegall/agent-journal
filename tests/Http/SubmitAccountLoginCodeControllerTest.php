<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Drivers\Accounts\Commands\ShowAccountLoginChallenge\ShowAccountLoginChallengeCommand;
use App\Engine\Drivers\Accounts\Commands\StartAccountLogin\StartAccountLoginCommand;
use App\Engine\Drivers\Accounts\Data\LoginChallengeData;
use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;
use App\Engine\Drivers\Accounts\Providers\ClaudeAccountProvider;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Controllers\Accounts\SubmitAccountLoginCodeController;
use Illuminate\Support\Facades\Queue;
use PhpOption\None;

#[Tests(SubmitAccountLoginCodeController::class)]
final class SubmitAccountLoginCodeControllerTest extends EngineTestCase
{
    public function test_the_pasted_code_reaches_the_waiting_login(): void
    {
        Queue::fake();
        $root = storage_path('framework/testing/accounts-'.uniqid());
        config(['journal.accounts.root' => $root]);
        $authenticatedActorId = $this->actor()->getKey();
        $login = $this->dispatch(new StartAccountLoginCommand($authenticatedActorId, new StartAccountLoginData(new ClaudeAccountProvider(), 'Main')));
        $challenge = new LoginChallengeData('https://claude.ai/oauth/authorize?z-FAKE', None::create());
        $this->dispatch(new ShowAccountLoginChallengeCommand($login->id, $challenge));

        $this->from('/agents')->post("/accounts/logins/{$login->id}/code", ['code' => 'fake-code'])->assertRedirect('/agents');

        $this->assertSame('fake-code', file_get_contents("{$root}/logins/{$login->id}/reply/code"));
    }
}
