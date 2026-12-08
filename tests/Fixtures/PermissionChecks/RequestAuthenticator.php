<?php

declare(strict_types=1);

namespace Tests\Fixtures\PermissionChecks;

use App\Actors\Contracts\Actor;
use App\Messages\Exceptions\InboxUnavailable;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * HTTP middleware that refuses a request nobody signed in to: authentication, which the check leaves alone.
 */
final readonly class RequestAuthenticator
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof Actor) {
            throw InboxUnavailable::forId('none');
        }

        $this->assertSignedIn($user);

        return $next($request);
    }

    private function assertSignedIn(Actor $user): void
    {
        if ($user->actorId() === '') {
            throw InboxUnavailable::forId('none');
        }
    }
}
