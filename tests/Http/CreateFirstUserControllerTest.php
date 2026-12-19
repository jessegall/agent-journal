<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Controllers\Setup\CreateFirstUserController;
use App\Models\User;

#[Tests(CreateFirstUserController::class)]
final class CreateFirstUserControllerTest extends EngineTestCase
{
    private const string STRONG_PASSWORD = 'Correct-Horse-9';

    public function test_without_a_user_every_page_sends_to_the_setup(): void
    {
        $this->get('/login')->assertRedirect('/setup');
    }

    public function test_the_password_creates_the_first_user_from_the_draft_and_signs_them_in(): void
    {
        $this->post('/setup/name', [
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
        ]);

        $this->post('/setup/email', ['email' => 'ada@example.com']);

        $this->post('/setup', ['password' => self::STRONG_PASSWORD])->assertRedirect('/setup/security');

        $user = User::query()->firstOrFail();

        $this->assertSame(['Ada', 'Lovelace', 'ada@example.com'], [$user->first_name, $user->last_name, $user->email]);
        $this->assertSame(implode(' ', [$user->first_name, $user->last_name]), $user->name);
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_password_that_is_too_easy_to_guess_is_refused(): void
    {
        $this->post('/setup/name', ['first_name' => 'Ada']);
        $this->post('/setup/email', ['email' => 'ada@example.com']);

        $this->withExceptionHandling();
        $this->post('/setup', ['password' => 'short'])->assertSessionHasErrors('password');

        $this->assertFalse(User::query()->exists());
    }

    public function test_once_a_user_exists_the_setup_sends_to_sign_in(): void
    {
        $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));

        $this->get('/setup')->assertRedirect('/login');
        $this->post('/setup', ['password' => self::STRONG_PASSWORD])->assertRedirect('/login');
    }
}
