<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Middleware\Web;

use App\Deprecated\Http\Resolvers\Access\FirstAccountResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * While the journal has no account, signing in leads into setup, which makes the first one; every page that needs a
 * signed-in user sends a guest here first, so every request reaches setup.
 *
 * @deprecated
 */
final readonly class SendToSetupWithoutAccount
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (FirstAccountResolver::now()->exists()) {
            return $next($request);
        }

        return redirect()->route('account-setup.welcome');
    }
}
