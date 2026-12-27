<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Actors\Commands\ConfirmTwoStep\ConfirmTwoStepCommand;
use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Http\Controllers\SignIn\ConfirmSignInCodeController;
use App\Http\Pages\Login\Data\PendingSignInData;
use App\Models\User;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ConfirmSignInCodeController::class)]
final class ConfirmSignInCodeControllerTest extends EngineTestCase
{
    private const string PASSWORD = 'secret-words';

    public function test_the_apps_code_signs_in_the_user_whose_password_matched(): void
    {
        $user = $this->userWaitingForTheCode();
        $secret = Fortify::currentEncrypter()->decrypt($user->two_factor_secret);
        $code = new Google2FA()->getCurrentOtp($secret);

        $this->post('/login/code', ['code' => $code])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    public function test_the_apps_code_signs_in_once(): void
    {
        $this->withExceptionHandling();

        $user = $this->userWaitingForTheCode();
        $secret = Fortify::currentEncrypter()->decrypt($user->two_factor_secret);
        $code = new Google2FA()->getCurrentOtp($secret);

        $this->post('/login/code', ['code' => $code])->assertRedirect('/');
        $this->post('/logout');
        $this->givePassword();
        $this->post('/login/code', ['code' => $code])->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_a_backup_code_signs_in_once(): void
    {
        $user = $this->userWaitingForTheCode();
        $backupCode = $user->recoveryCodes()[0];

        $this->post('/login/code', ['recovery_code' => $backupCode])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->assertNotContains($backupCode, $user->refresh()->recoveryCodes());
    }

    public function test_a_wrong_code_is_refused(): void
    {
        $this->withExceptionHandling();
        $this->userWaitingForTheCode();

        $this->post('/login/code', ['code' => '000000'])->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_a_code_without_a_matched_password_goes_back_to_sign_in(): void
    {
        $this->post('/login/code', ['code' => '000000'])->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_a_sign_in_that_waited_too_long_starts_over(): void
    {
        $user = $this->userWaitingForTheCode();

        $this->travel(PendingSignInData::MINUTES_LIMIT + 1)->minutes();
        $this->post('/login/code', ['recovery_code' => $user->recoveryCodes()[0]])->assertRedirect('/login');

        $this->assertGuest();
    }

    /**
     * A user with two-step sign-in on whose password just matched.
     */
    private function userWaitingForTheCode(): User
    {
        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', self::PASSWORD));

        $this->actingAs($user)->post('/setup/security');
        $this->asActor($user, fn () => $this->dispatch(new ConfirmTwoStepCommand()));

        $this->post('/logout');

        $this->givePassword();

        return $user->refresh();
    }

    /**
     * Sends the sign-in form with the right password, after which the code is still to come.
     */
    private function givePassword(): void
    {
        $this->post('/login', [
            'email' => 'ada@example.com',
            'password' => self::PASSWORD,
        ]);
    }
}
