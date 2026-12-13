<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Controllers\Setup\SaveSetupEmailController;
use Inertia\Testing\AssertableInertia;

#[Tests(SaveSetupEmailController::class)]
final class SaveSetupEmailControllerTest extends EngineTestCase
{
    public function test_the_email_is_kept_for_the_next_step(): void
    {
        $this->post('/setup/email', ['email' => 'ada@example.com'])->assertRedirect('/setup/password');

        $this->get('/setup/email')->assertInertia(fn (AssertableInertia $page) => $page->where('email', 'ada@example.com'));
    }

    public function test_something_that_is_no_email_is_refused(): void
    {
        $this->withExceptionHandling();

        $this->post('/setup/email', ['email' => 'ada'])->assertSessionHasErrors('email');
    }
}
