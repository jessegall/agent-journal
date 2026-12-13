<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Http\Controllers\UpdateIntegrationAccountController;
use Domain\Integrations\Tests\Support\SeedsIntegrations;

#[Tests(UpdateIntegrationAccountController::class)]
final class UpdateIntegrationAccountControllerTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_script_connects_the_account_with_no_session(): void
    {
        $secrets = $this->fakeSecrets();

        $this->fakeGithub();

        $account = $this->waitingAccount($this->actor());
        $code = $this->codeOf($account->id);

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', "Bearer {$code}")
            ->post('/integrations/github/connect', ['token' => 'fake-token-for-tests'])
            ->assertOk();

        $this->assertDatabaseHas('integration_accounts', [
            'id' => $account->id,
            'status' => 'connected',
            'login' => self::FAKE_LOGIN,
        ]);

        $this->assertSame(1, $secrets->count());
    }

    public function test_a_wrong_code_is_refused(): void
    {
        $this->withExceptionHandling();

        $secrets = $this->fakeSecrets();

        $this->fakeGithub();

        $this->waitingAccount($this->actor());

        $this->withHeader('Authorization', 'Bearer '.str_repeat('a', 64))
            ->post('/integrations/github/connect', ['token' => 'fake-token-for-tests'])
            ->assertForbidden();

        $this->assertSame(0, $secrets->count());
    }

    public function test_no_code_is_refused(): void
    {
        $this->withExceptionHandling();
        $this->fakeSecrets();

        $this->post('/integrations/github/connect', ['token' => 'fake-token-for-tests'])->assertForbidden();
    }
}
