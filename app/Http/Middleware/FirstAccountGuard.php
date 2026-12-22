<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Support\SetupCode;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Symfony\Component\HttpFoundation;

/**
 * Lets somebody make the first account with the code the installer printed, while the journal has no account.
 */
final readonly class FirstAccountGuard
{
    public function __construct(
        private Redirector $redirect,
        private SetupCode $setupCode,
    ) {}

    /**
     * Goes to sign-in once an account exists, and to the page for the code first when the browser does not have it.
     */
    public function handle(Request $request, Closure $next): HttpFoundation\Response
    {
        if (User::query()->exists()) {
            return $this->redirect->route('login');
        }

        $isAtCode = $request->routeIs('setup.code', 'setup.code.store');

        if ($this->setupCode->allows($request)) {
            if ($isAtCode) {
                return $this->redirect->route('setup');
            }

            return $next($request);
        }

        if ($isAtCode) {
            return $next($request);
        }

        return $this->redirect->route('setup.code');
    }
}
