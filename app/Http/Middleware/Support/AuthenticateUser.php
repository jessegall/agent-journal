<?php

declare(strict_types=1);

namespace App\Http\Middleware\Support;

use App\Access\Contracts\AuthoritySource;
use App\Access\Contracts\JournalAdmission;
use App\Access\Dtos\InboxMemberAuthority;
use App\Access\Dtos\OwnerAuthority;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Actors\Contracts\CurrentActorSetter;
use App\Http\Exceptions\JournalAccessRefused;
use App\Inboxes\Contracts\InboxEligibility;
use App\Inboxes\Contracts\InboxMemberRouteRegistry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Makes the signed-in user the actor of this request, after the journal access policy lets them in. It runs after
 * the session authentication and before route binding, so nothing is read for a user who may not use the journal.
 */
final readonly class AuthenticateUser
{
    public function __construct(
        private JournalAdmission $admission,
        private InboxEligibility $inboxes,
        private InboxMemberRouteRegistry $memberRoutes,
        private CurrentActorSetter $actors,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof Actor) {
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
        if ($this->admission->admits($user)) {
            return new OwnerAuthority('the web sign-in');
        }

        if (! $this->inboxes->isAdmitted(ActorReference::of($user)) || ! $this->isMemberRoute($request)) {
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
}
