<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Middleware\Web;

use App\Deprecated\Http\Pages\Accounts\Setup\Resolvers\AccountDraftDataResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The account is made only from a draft with its name and email; otherwise setup goes back to the name step.
 *
 * @deprecated
 */
final readonly class IncompleteDraftRedirect
{
    public function __construct(private AccountDraftDataResolver $drafts) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->drafts->resolve()->isComplete()) {
            return $next($request);
        }

        return redirect()->route('account-setup.name');
    }
}
