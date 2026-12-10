<?php

declare(strict_types=1);

namespace App\Http\Controllers\SignIn;

use App\Http\Requests\SignInRequest;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\ValidationException;

/**
 * Signs a person in with their email and password, on Laravel's default login.
 */
final readonly class SignInController
{
    public function __construct(private StatefulGuard $guard, private Redirector $redirect) {}

    /**
     * Signs the user in, refusing wrong credentials.
     */
    public function __invoke(SignInRequest $request): RedirectResponse
    {
        if (! $this->guard->attempt($request->credentials(), $request->shouldRemember())) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        $request->session()->regenerate();

        return $this->redirect->intended('/');
    }
}
