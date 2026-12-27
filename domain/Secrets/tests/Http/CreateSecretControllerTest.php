<?php

declare(strict_types=1);

namespace Domain\Secrets\Tests\Http;

use Domain\Secrets\Http\Controllers\CreateSecretController;
use Domain\Secrets\Models\Secret;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateSecretController::class)]
final class CreateSecretControllerTest extends EngineTestCase
{
    public function test_a_user_saves_a_secret_and_gets_the_token_for_a_message(): void
    {
        $this->fakeSecrets();
        $this->actor();

        $response = $this->post('/secrets', [
            'name' => 'Build server',
            'value' => 'a-value',
        ])->assertRedirect();

        $secret = Secret::query()->sole();

        $response->assertInertiaFlash('secretToken', $secret->token());

        $this->assertSame('Build server', $secret->name);
    }

    public function test_a_visitor_saves_none(): void
    {
        $this->actor();
        $this->signOut();
        $this->withExceptionHandling();

        $this->post('/secrets', [
            'name' => 'Build server',
            'value' => 'a-value',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('secrets', 0);
    }
}
