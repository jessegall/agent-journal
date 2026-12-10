<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Middleware\Support;

use App\Deprecated\Access\Contracts\AuthoritySource;
use App\Deprecated\Access\Dtos\InboxMemberAuthority;
use App\Deprecated\Access\Dtos\OwnerAuthority;
use App\Deprecated\Access\Models\User;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\Actor;
use App\Deprecated\Actors\Contracts\CurrentActorSetter;
use App\Deprecated\Http\Exceptions\JournalAccessRefused;
use App\Inboxes\Contracts\InboxMemberRouteRegistry;
use Closure;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Makes the signed-in user the actor of this request, after the journal access policy lets them in. It runs after
 * the session authentication and before route binding, so nothing is read for a user who may not use the journal.
 *
 * @deprecated
 */
final readonly class AuthenticateUser
{
    public function __construct(
        private Gate $gate,
        private InboxMemberRouteRegistry $memberRoutes,
        private CurrentActorSetter $actors,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $this->isActor($user)) {
            throw JournalAccessRefused::forUser();
        }

        $actor = ActorReference::of($user);
        $authority = $this->authorityOf($user, $request);

        return $this->actors->within(
            $actor,
            $authority,
            fn (): Response => $next($request),
        );
    }

    /**
     * The owner gets the owner's authority; a user admitted to inboxes gets an inbox member's, on the routes opened to
     * inbox members alone.
     *
     * @throws JournalAccessRefused
     */
    private function authorityOf(Actor $user, Request $request): AuthoritySource
    {
        if ($this->gate->forUser($user)->allows('useJournal', User::class)) {
            return new OwnerAuthority('the web sign-in');
        }

        if ($this->hasUnavailableMemberRoute($user, $request)) {
            throw JournalAccessRefused::forUser();
        }

        return new InboxMemberAuthority('the web sign-in');
    }

    private function isMemberRoute(Request $request): bool
    {
        $route = $request->route();

        if ($route === null) {
            return false;
        }

        return $this->memberRoutes->admits((string) $route->getName());
    }

    /** @phpstan-assert-if-true Actor $user */
    private function isActor(mixed $user): bool
    {
        return $user instanceof Actor;
    }

    private function hasUnavailableMemberRoute(Actor $user, Request $request): bool
    {
        return ! $this->gate->forUser($user)->allows('useInboxes', User::class) || ! $this->isMemberRoute($request);
    }
}
