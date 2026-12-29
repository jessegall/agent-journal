<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Http\Controllers\Setup\ConfirmTwoStepController;
use App\Models\User;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ConfirmTwoStepController::class)]
final class ConfirmTwoStepControllerTest extends EngineTestCase
{
    public function test_the_code_the_app_shows_turns_two_step_on(): void
    {
        $user = $this->userWithSecret();
        $secret = Fortify::currentEncrypter()->decrypt($user->two_factor_secret);
        $code = new Google2FA()->getCurrentOtp($secret);

        $this->actingAs($user)->post('/setup/scan', ['code' => $code])->assertRedirect('/setup/codes');

        $this->assertNotNull($user->refresh()->two_factor_confirmed_at);
    }

    public function test_a_code_that_does_not_match_is_refused(): void
    {
        $this->withExceptionHandling();

        $user = $this->userWithSecret();

        $this->actingAs($user)->post('/setup/scan', ['code' => '000000'])->assertSessionHasErrors('code');

        $this->assertNull($user->refresh()->two_factor_confirmed_at);
    }

    public function test_a_user_who_linked_no_app_yet_is_refused_in_words(): void
    {
        $this->withExceptionHandling();

        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));

        $this->actingAs($user)->post('/setup/scan', ['code' => '000000'])->assertSessionHasErrors('code');

        $this->assertNull($user->refresh()->two_factor_confirmed_at);
    }

    /**
     * A user who turned two-step on but has not confirmed it yet.
     */
    private function userWithSecret(): User
    {
        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));

        $this->actingAs($user)->post('/setup/security');

        return $user->refresh();
    }
}
