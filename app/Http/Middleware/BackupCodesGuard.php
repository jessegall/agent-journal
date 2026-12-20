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
 * Shows the backup codes only in the minutes after two-step sign-in was turned on.
 */
final readonly class BackupCodesGuard
{
    public function __construct(
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Goes on while the codes are still shown, and to the last step otherwise.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = User::ofActor($this->current->actor());

        if (! $user->hasJustConfirmedTwoStep()) {
            return $this->redirect->route('setup.done');
        }

        return $next($request);
    }
}
