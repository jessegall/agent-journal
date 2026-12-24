<?php

declare(strict_types=1);

namespace App\Http\Controllers\SignIn;

use App\Engine\Options\Option;
use App\Http\Pages\Login\Data\PendingSignInData;
use App\Http\Requests\Login\ConfirmSignInCodeRequest;
use App\Models\User;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;

final readonly class ConfirmSignInCodeController
{
    public function __construct(
        private StatefulGuard $guard,
        private TwoFactorAuthenticationProvider $provider,
        private Redirector $redirect,
    ) {}

    /**
     * Signs in the user whose password matched, once the app's code or a backup code matches; a backup code works
     * once. Without a pending sign-in it goes back to sign-in.
     */
    public function __invoke(ConfirmSignInCodeRequest $request): RedirectResponse
    {
        $session = $request->session();
        $pending = PendingSignInData::fromSession($session);

        if ($pending->isEmpty()) {
            return $this->redirect->route('login');
        }

        return $this->signIn($pending->get(), $request);
    }

    /**
     * Signs the pending user in once the code matches.
     */
    private function signIn(PendingSignInData $pending, ConfirmSignInCodeRequest $request): RedirectResponse
    {
        $session = $request->session();
        $user = User::query()->findOrFail($pending->userId);

        $this->assertCodeMatches($user, $request);

        $this->guard->login($user, $pending->shouldRemember);

        PendingSignInData::forgetIn($session);

        $session->regenerate();

        return $this->redirect->intended('/');
    }

    /**
     * Refuses a code that matches neither the app nor one of the user's backup codes, and spends a backup code that
     * matches.
     */
    private function assertCodeMatches(User $user, ConfirmSignInCodeRequest $request): void
    {
        $recoveryCode = $request->recoveryCode();

        $isBackupCode = Option::fromValue($recoveryCode)->isDefined()
            && in_array($recoveryCode, $user->recoveryCodes(), true);

        if ($isBackupCode) {
            $user->replaceRecoveryCode($recoveryCode);

            return;
        }

        $secret = Fortify::currentEncrypter()->decrypt($user->two_factor_secret);

        if (! $this->isAppCode($secret, $request)) {
            throw ValidationException::withMessages(['code' => __('core.controllers.sign_in.confirm_code.wrong_code')]);
        }
    }

    /**
     * Whether the request carries a code the user's authenticator app gives for the secret.
     */
    private function isAppCode(string $secret, ConfirmSignInCodeRequest $request): bool
    {
        return Option::fromValue($request->code())->isDefined() && $this->provider->verify($secret, $request->code());
    }
}
