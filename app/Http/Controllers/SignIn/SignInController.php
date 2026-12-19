<?php

declare(strict_types=1);

namespace App\Http\Controllers\SignIn;

use App\Http\Pages\Login\Data\PendingSignInData;
use App\Http\Requests\SignInRequest;
use App\Models\User;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\ValidationException;

/**
 * Signs a user in with their email and password, on Laravel's default login.
 */
final readonly class SignInController
{
    public function __construct(
        private StatefulGuard $guard,
        private Redirector $redirect,
    ) {}

    /**
     * Signs the user in, or requires the two-step code of a user who turned it on; refuses wrong credentials.
     */
    public function __invoke(SignInRequest $request): RedirectResponse
    {
        if (! $this->guard->validate($request->credentials())) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        $user = User::ofEmail($request->string('email')->toString());

        if ($user->hasEnabledTwoFactorAuthentication()) {
            return $this->waitForTheCode($user, $request);
        }

        $this->guard->login($user, $request->shouldRemember());

        $request->session()->regenerate();

        return $this->redirect->intended('/');
    }

    /**
     * Keeps the sign-in until the user gives the two-step code, and requires it.
     */
    private function waitForTheCode(User $user, SignInRequest $request): RedirectResponse
    {
        $pending = PendingSignInData::from([
            'userId' => $user->actorId(),
            'shouldRemember' => $request->shouldRemember(),
        ]);

        $pending->keepIn($request->session());

        return $this->redirect->route('login.code');
    }
}
