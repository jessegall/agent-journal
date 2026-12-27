<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Drivers\Accounts\Enums\AccountLoginStatus;
use App\Engine\Drivers\Accounts\Jobs\RunAccountLogin;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Http\Controllers\Accounts\StartAccountLoginController;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartAccountLoginController::class)]
final class StartAccountLoginControllerTest extends EngineTestCase
{
    public function test_the_viewer_starts_a_provider_login_and_goes_back_to_an_address_that_names_it(): void
    {
        Queue::fake();

        $this->actor();

        $response = $this->from('/agents?search=ada')->post('/accounts/logins', ['provider' => 'codex']);

        $login = AccountLogin::query()->sole();

        $response->assertRedirect("/agents?search=ada&login={$login->id}");
        $this->assertSame(AccountLoginStatus::Starting, $login->status);
        Queue::assertPushed(RunAccountLogin::class);
    }
}
