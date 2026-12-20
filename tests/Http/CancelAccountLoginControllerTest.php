<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Drivers\Accounts\Commands\StartAccountLogin\StartAccountLoginCommand;
use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;
use App\Engine\Drivers\Accounts\Enums\AccountLoginStatus;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Http\Controllers\Accounts\CancelAccountLoginController;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(CancelAccountLoginController::class)]
final class CancelAccountLoginControllerTest extends EngineTestCase
{
    public function test_a_running_sign_in_the_user_left_ends_as_cancelled(): void
    {
        Queue::fake();

        $this->actor();

        $login = $this->dispatch(
            new StartAccountLoginCommand(StartAccountLoginData::fromClaudeAccountProvider(new ClaudeAccountProvider())),
        );

        $this->from('/accounts')->post("/accounts/logins/{$login->id}/cancel")->assertRedirect('/accounts');

        $this->assertTrue(AccountLoginStatus::Cancelled->is(AccountLogin::query()->findOrFail($login->id)->status));
    }

    public function test_a_sign_in_of_somebody_else_is_not_found(): void
    {
        Queue::fake();

        $this->actor();

        $login = $this->dispatch(
            new StartAccountLoginCommand(StartAccountLoginData::fromClaudeAccountProvider(new ClaudeAccountProvider())),
        );

        $this->withExceptionHandling();

        $this->actingAs($this->newActor())->post("/accounts/logins/{$login->id}/cancel")->assertNotFound();
    }
}
