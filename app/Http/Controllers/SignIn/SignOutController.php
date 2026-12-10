<?php

declare(strict_types=1);

namespace App\Http\Controllers\SignIn;

use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;

/**
 * Signs the person out and ends their session.
 */
final readonly class SignOutController
{
    public function __construct(private StatefulGuard $guard, private Redirector $redirect) {}

    public function __invoke(Request $request): RedirectResponse
    {
        $this->guard->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->redirect->route('login');
    }
}
