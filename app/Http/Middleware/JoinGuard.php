<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends a user who opens their join link again to sign in, as the link has done its work.
 */
final readonly class JoinGuard
{
    public function __construct(private Redirector $redirect) {}

    /**
     * Goes to sign-in for a user who joined, or who is gone.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $userId = (string) $route?->originalParameter('user');
        $user = User::query()->find($userId);

        if ($user?->hasJoined() === false) {
            return $next($request);
        }

        return $this->redirect->route('login');
    }
}
