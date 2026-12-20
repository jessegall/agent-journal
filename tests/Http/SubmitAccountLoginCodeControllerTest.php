<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Drivers\Accounts\Commands\ShowAccountLoginChallenge\ShowAccountLoginChallengeCommand;
use App\Engine\Drivers\Accounts\Commands\StartAccountLogin\StartAccountLoginCommand;
use App\Engine\Drivers\Accounts\Data\LoginChallengeData;
use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;
use App\Http\Controllers\Accounts\SubmitAccountLoginCodeController;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(SubmitAccountLoginCodeController::class)]
final class SubmitAccountLoginCodeControllerTest extends EngineTestCase
{
    public function test_the_pasted_code_reaches_the_waiting_login(): void
    {
        Queue::fake();

        $root = storage_path('framework/testing/accounts-'.uniqid());

        config(['journal.accounts.root' => $root]);

        $authenticatedActorId = $this->actor()->actorId();

        $login = $this->dispatch(
            new StartAccountLoginCommand(StartAccountLoginData::fromClaudeAccountProvider(new ClaudeAccountProvider())),
        );

        $challenge = LoginChallengeData::new('https://claude.ai/oauth/authorize?z-FAKE');

        $this->dispatch(new ShowAccountLoginChallengeCommand($login->id, $challenge));

        $this->from('/agents')
            ->post("/accounts/logins/{$login->id}/code", ['code' => 'fake-code'])
            ->assertRedirect('/agents');

        $actual = file_get_contents("{$root}/logins/{$login->id}/reply/code");

        $this->assertSame('fake-code', $actual);
    }

    public function test_a_sign_in_of_somebody_else_is_not_found(): void
    {
        Queue::fake();

        $this->actor();

        $login = $this->dispatch(
            new StartAccountLoginCommand(StartAccountLoginData::fromClaudeAccountProvider(new ClaudeAccountProvider())),
        );

        $this->withExceptionHandling();

        $this->actingAs($this->newActor())->post("/accounts/logins/{$login->id}/code", ['code' => 'code'])->assertNotFound();
    }
}
