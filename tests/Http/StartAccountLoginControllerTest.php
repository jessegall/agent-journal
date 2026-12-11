<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Drivers\Accounts\Enums\AccountLoginStatus;
use App\Engine\Drivers\Accounts\Jobs\RunAccountLogin;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Controllers\Accounts\StartAccountLoginController;
use Illuminate\Support\Facades\Queue;

#[Tests(StartAccountLoginController::class)]
final class StartAccountLoginControllerTest extends EngineTestCase
{
    public function test_the_viewer_starts_a_provider_login_and_goes_back(): void
    {
        Queue::fake();
        $this->actor();

        $this->from('/agents')->post('/accounts/logins', ['provider' => 'codex', 'label' => 'Work'])->assertRedirect('/agents');

        $login = AccountLogin::query()->sole();
        $this->assertSame(AccountLoginStatus::Starting, $login->status);
        Queue::assertPushed(RunAccountLogin::class);
    }
}
