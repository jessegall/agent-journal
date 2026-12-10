<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Middleware\Web;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A two-step sign-in step opens only while a sign-in waits for its second step; otherwise it leads back to sign-in.
 *
 * @deprecated
 */
final readonly class MissingChallengeRedirect
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $session = $request->session();

        if ($session->has('login.id')) {
            return $next($request);
        }

        return redirect()->route('login');
    }
}
