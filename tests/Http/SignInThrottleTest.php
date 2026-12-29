<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Actors\Commands\ConfirmTwoStep\ConfirmTwoStepCommand;
use App\Http\Middleware\SignInThrottle;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SignInThrottle::class)]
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

    public function test_a_list_where_the_email_belongs_is_refused_in_words(): void
    {
        $this->user();
        $this->withExceptionHandling();

        $this->post('/login', ['email' => ['ada@example.com'], 'password' => 'secret-words'])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_capitals_and_spaces_in_the_email_give_no_more_guesses(): void
    {
        $this->user();
        $this->withExceptionHandling();

        $spellings = ['ada@example.com', 'ADA@example.com', 'Ada@Example.com', ' ada@example.com', "ada@example.com\u{00A0}"];

        foreach ($spellings as $spelling) {
            $this->signIn('wrong', $spelling)->assertSessionHasErrors('email');
        }

        $this->signIn('secret-words', 'adA@example.com ')->assertSessionHasErrors('tries');
        $this->signIn('secret-words')->assertSessionHasErrors('tries');

        $this->assertGuest();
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
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$guess}"])->post('/login/code', [
                'recovery_code' => 'wrong',
            ]);
        }

        $code = $user->refresh()->recoveryCodes()[0];

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->post('/login/code', ['recovery_code' => $code])->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_visitors_behind_one_proxy_are_counted_apart_and_a_made_up_address_changes_nothing(): void
    {
        $this->user();

        $this->withExceptionHandling();

        for ($guess = 1; $guess <= 5; $guess++) {
            $this->signInFrom("9.9.9.{$guess}, 81.2.3.4, 10.0.0.2", 'wrong')->assertSessionHasErrors('email');
        }

        $this->signInFrom('9.9.9.9, 81.2.3.4, 10.0.0.2', 'secret-words')->assertSessionHasErrors('tries');
        $this->signInFrom('81.2.3.5, 10.0.0.2', 'secret-words')->assertRedirect('/');

        $this->assertAuthenticated();
    }

    public function test_one_email_is_guessed_a_hundred_times_a_minute_from_all_addresses_together(): void
    {
        $this->user();
        $this->withExceptionHandling();

        $this->signInFrom('81.2.3.4', 'wrong')->assertSessionHasErrors('email');

        $name = 'sign-in-every-address:'.hash('sha256', 'ada@example.com');

        $this->assertSame(1, (int) RateLimiter::attempts($name));

        RateLimiter::increment($name, amount: 99);

        $this->signInFrom('81.2.4.1', 'secret-words')->assertSessionHasErrors('tries');
    }

    /**
     * Sends the sign-in form through a proxy at a private address that passes on whose request it is.
     *
     * @param  string  $forwardedFor
     * @param  string  $password
     * @return TestResponse
     */
    private function signInFrom(string $forwardedFor, string $password): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => '172.18.0.5'])
            ->withHeaders(['X-Forwarded-For' => $forwardedFor])
            ->signIn($password);
    }

    /**
     * Sends the sign-in form with the password.
     *
     * @param  string  $password
     * @param  string  $email
     * @return TestResponse
     */
    private function signIn(string $password, string $email = 'ada@example.com'): TestResponse
    {
        return $this->post('/login', [
            'email' => $email,
            'password' => $password,
        ]);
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
