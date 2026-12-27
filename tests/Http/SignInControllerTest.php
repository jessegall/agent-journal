<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Actors\Commands\ConfirmTwoStep\ConfirmTwoStepCommand;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Controllers\SignIn\SignInController;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SignInController::class)]
final class SignInControllerTest extends EngineTestCase
{
    public function test_the_sign_in_page_shows_an_empty_form(): void
    {
        $this->user();

        $this->get('/login')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('login/Index')
            ->where('form.email', null));
    }

    public function test_the_right_password_signs_in_and_acts_as_the_user(): void
    {
        $user = $this->user();

        $this->post('/login', [
            'email' => 'ada@example.com',
            'password' => 'secret-words',
        ])->assertRedirect('/');

        $this->post('/logout');

        $this->actingAs($user)->get('/inboxes');

        $this->assertSame($user->actorId(), $this->app->make(CurrentActor::class)->actor()->actorId());
    }

    public function test_a_user_with_two_step_on_gives_the_code_before_signing_in(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post('/setup/security');
        $this->asActor($user, fn () => $this->dispatch(new ConfirmTwoStepCommand()));

        $this->post('/logout');

        $this->post('/login', [
            'email' => 'ada@example.com',
            'password' => 'secret-words',
        ])->assertRedirect('/login/code');

        $this->assertGuest();
    }

    public function test_a_wrong_password_is_refused(): void
    {
        $this->user();

        $this->assertThrows(
            fn () => $this->post('/login', [
                'email' => 'ada@example.com',
                'password' => 'wrong',
            ]),
            ValidationException::class,
        );

        $this->assertGuest();
    }

    public function test_signing_out_ends_the_session(): void
    {
        $this->actingAs($this->user());

        $this->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
    }

    private function user(): User
    {
        $user = new User();

        $user->name = 'Ada';
        $user->email = 'ada@example.com';
        $user->password = 'secret-words';

        $user->save();

        return $user;
    }
}
