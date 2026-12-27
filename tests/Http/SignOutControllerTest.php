<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Controllers\SignIn\SignOutController;
use Inertia\Support\SessionKey;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SignOutController::class)]
final class SignOutControllerTest extends EngineTestCase
{
    public function test_the_browser_forgets_the_pages_it_kept_when_the_user_signs_out(): void
    {
        $this->actor();

        $this->post('/logout')->assertRedirect('/login')->assertSessionHas(SessionKey::CLEAR_HISTORY, true);
    }
}
