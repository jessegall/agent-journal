<?php

declare(strict_types=1);

namespace App\Http\Controllers\SignIn;

use App\Http\Requests\SignOutRequest;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Inertia\ResponseFactory;

/**
 * Signs the user out and ends their session.
 */
final readonly class SignOutController
{
    public function __construct(
        private StatefulGuard $guard,
        private Redirector $redirect,
        private ResponseFactory $inertia,
    ) {}

    /**
     * Signs the user out and goes to the sign-in page, where the browser forgets every page it showed.
     */
    public function __invoke(SignOutRequest $request): RedirectResponse
    {
        $this->guard->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $this->inertia->clearHistory();

        return $this->redirect->route('login');
    }
}
