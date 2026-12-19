<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Controllers\SignIn\SignOutController;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia;

#[EngineTest(SignOutController::class)]
final class SignOutControllerTest extends EngineTestCase
{
    public function test_the_browser_keeps_pages_encrypted_and_forgets_them_when_the_user_signs_out(): void
    {
        $this->actor();

        $shown = AssertableInertia::fromTestResponse($this->get('/settings'))->toArray();

        $this->assertArrayHasKey('encryptHistory', $shown);

        $this->post('/logout')->assertRedirect('/login')->assertSessionHas(SessionKey::CLEAR_HISTORY, true);
    }
}
