<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Controllers\Setup\OpenSetupController;
use App\Models\User;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OpenSetupController::class)]
final class OpenSetupControllerTest extends EngineTestCase
{
    public function test_a_server_asks_for_the_code_from_whoever_comes_without_it_or_with_a_wrong_one(): void
    {
        config(['journal.setup_code' => 'the-code']);

        $this->get('/setup')->assertRedirect('/setup/code');
        $this->get('/setup/code')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Code')
            ->etc());

        $this->get('/setup/open/wrong')->assertRedirect('/setup')->assertCookie(config('session.cookie').'-setup_code', 'wrong');

        $this->withCookie('setup_code', 'wrong')->get('/setup/name')->assertRedirect('/setup/code');
        $this->withCookie('setup_code', 'wrong')->post('/setup', ['password' => 'Correct-Horse-9'])
            ->assertRedirect('/setup/code');

        $this->assertFalse(User::query()->exists());
    }

    public function test_the_printed_address_opens_the_setup_in_that_browser(): void
    {
        config(['journal.setup_code' => 'the-code']);

        $this->get('/setup/open/the-code')->assertRedirect('/setup')->assertCookie(config('session.cookie').'-setup_code', 'the-code');

        $this->withCookie('setup_code', 'the-code')->get('/setup')->assertOk();
        $this->withCookie('setup_code', 'the-code')->get('/setup/code')->assertRedirect('/setup');
    }

    public function test_a_journal_on_your_own_machine_asks_for_no_code(): void
    {
        $this->get('/setup')->assertOk();
    }
}
