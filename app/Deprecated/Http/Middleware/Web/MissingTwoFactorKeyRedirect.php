<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Middleware\Web;

use App\Deprecated\Http\Pages\Accounts\Setup\Resolvers\SignedInAccountResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The scan step opens only once the account has a two-step sign-in key; otherwise it leads back to the two-step step.
 *
 * @deprecated
 */
final readonly class MissingTwoFactorKeyRedirect
{
    public function __construct(private SignedInAccountResolver $account) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->account->resolve()->hasTwoFactorKey()) {
            return $next($request);
        }

        return redirect()->route('account-setup.two-step');
    }
}
