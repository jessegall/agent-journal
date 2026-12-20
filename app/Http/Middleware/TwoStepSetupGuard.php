<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Actors\CurrentActor;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Symfony\Component\HttpFoundation\Response;

/**
 * Closes the steps that show or make the two-step secret once the user has two-step sign-in on, so an open browser never
 * gives it away.
 */
final readonly class TwoStepSetupGuard
{
    public function __construct(
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Goes on while two-step sign-in is off, and to the next step when it is on.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = User::ofActor($this->current->actor());

        if ($user->hasEnabledTwoFactorAuthentication()) {
            return $this->redirect->route('setup.codes');
        }

        return $next($request);
    }
}
