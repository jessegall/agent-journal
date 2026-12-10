<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Middleware\Web;

use App\Deprecated\Access\Exceptions\FirstAccountRefused;
use App\Deprecated\Http\Resolvers\Access\FirstAccountResolver;
use App\Deprecated\Http\Responses\PageActionResponder;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Setup's account steps are open only while the journal has no account: once one exists, they lead to sign-in, with
 * the note that the journal has its account.
 *
 * @deprecated
 */
final readonly class ExistingAccountRedirect
{
    public function __construct(private PageActionResponder $responses) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! FirstAccountResolver::now()->exists()) {
            return $next($request);
        }

        $note = FirstAccountRefused::SIGN_IN_NOTE;

        return $this->responses->onToWith(route('login'), FirstAccountRefused::NOTE_FLASH_KEY, $note);
    }
}
