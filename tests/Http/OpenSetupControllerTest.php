<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Controllers\Setup\OpenSetupController;
use App\Models\User;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(OpenSetupController::class)]
final class OpenSetupControllerTest extends EngineTestCase
{
    public function test_a_server_shows_where_the_code_is_to_whoever_comes_without_it_or_with_a_wrong_one(): void
    {
        config(['journal.setup_code' => 'the-code']);

        $this->withExceptionHandling();

        $this->get('/setup')->assertForbidden()->assertInertia(fn (AssertableInertia $page) => $page
            ->component('errors/NotFound')
            ->where('title', __('core.responses.setup_locked_responder.title'))
            ->etc());

        $this->get('/setup/open/wrong')->assertRedirect('/setup')->assertCookie('setup_code', 'wrong');

        $this->withCookie('setup_code', 'wrong')->get('/setup/name')->assertForbidden();
        $this->withCookie('setup_code', 'wrong')->post('/setup', ['password' => 'Correct-Horse-9'])->assertForbidden();

        $this->assertFalse(User::query()->exists());
    }

    public function test_the_printed_address_opens_the_setup_in_that_browser(): void
    {
        config(['journal.setup_code' => 'the-code']);

        $this->get('/setup/open/the-code')->assertRedirect('/setup')->assertCookie('setup_code', 'the-code');

        $this->withCookie('setup_code', 'the-code')->get('/setup')->assertOk();
    }

    public function test_a_journal_on_your_own_machine_asks_for_no_code(): void
    {
        $this->get('/setup')->assertOk();
    }
}
