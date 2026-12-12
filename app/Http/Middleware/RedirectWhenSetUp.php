<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Symfony\Component\HttpFoundation;

/**
 * Sends a visit to the first account's setup on to sign-in once the journal has an account.
 */
final readonly class RedirectWhenSetUp
{
    public function __construct(private Redirector $redirect) {}

    /**
     * Lets the setup through while no account exists, and goes to sign-in otherwise.
     */
    public function handle(Request $request, Closure $next): HttpFoundation\Response
    {
        if (User::query()->exists()) {
            return $this->redirect->route('login');
        }

        return $next($request);
    }
}
