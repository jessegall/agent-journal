<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Controllers\Setup\CreateFirstUserController;
use App\Http\Exceptions\SetupClosed;
use App\Models\User;

#[Tests(CreateFirstUserController::class)]
final class CreateFirstUserControllerTest extends EngineTestCase
{
    private const array FIRST_USER = [
        'name' => 'Ada',
        'email' => 'ada@example.com',
        'password' => 'secret-words',
        'password_confirmation' => 'secret-words',
    ];

    public function test_without_a_user_every_page_sends_to_the_setup(): void
    {
        $this->get('/login')->assertRedirect('/setup');
    }

    public function test_the_setup_makes_the_first_user_and_signs_them_in(): void
    {
        $this->post('/setup', self::FIRST_USER)->assertRedirect('/setup/accounts');

        $this->assertAuthenticatedAs(User::query()->firstOrFail());
    }

    public function test_once_a_user_exists_the_setup_is_closed(): void
    {
        User::createFirst('Ada', 'ada@example.com', 'secret-words');

        $this->get('/setup')->assertRedirect('/login');
        $this->assertThrows(fn () => $this->post('/setup', self::FIRST_USER), SetupClosed::class);
    }
}
