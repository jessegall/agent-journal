<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Actors\Commands\ConfirmTwoStep\ConfirmTwoStepCommand;
use App\Engine\Testing\EngineTestCase;
use App\Http\Middleware\SignInThrottle;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Tests\Support\Attributes\EngineTest;

#[EngineTest(SignInThrottle::class)]
final class SignInThrottleTest extends EngineTestCase
{
    public function test_the_right_password_is_refused_after_five_wrong_ones_until_a_minute_went_by(): void
    {
        $this->user();
        $this->withExceptionHandling();

        for ($guess = 0; $guess < 5; $guess++) {
            $this->signIn('wrong')->assertSessionHasErrors('email');
        }

        $this->signIn('secret-words')->assertSessionHasErrors('tries');
        $this->assertGuest();

        $this->travel(61)->seconds();

        $this->signIn('secret-words')->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_a_code_is_guessed_five_times_a_minute_from_any_address(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post('/setup/security');
        $this->asActor($user, fn () => $this->dispatch(new ConfirmTwoStepCommand()));
        $this->post('/logout');
        $this->withExceptionHandling();
        $this->signIn('secret-words')->assertRedirect('/login/code');

        for ($guess = 1; $guess <= 5; $guess++) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$guess}"])->post('/login/code', ['recovery_code' => 'wrong']);
        }

        $code = $user->refresh()->recoveryCodes()[0];

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->post('/login/code', ['recovery_code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    /**
     * Sends the sign-in form with the password.
     *
     * @return TestResponse
     */
    private function signIn(string $password): TestResponse
    {
        return $this->post('/login', ['email' => 'ada@example.com', 'password' => $password]);
    }

    /**
     * A user with a password.
     */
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
