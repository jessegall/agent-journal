<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Contracts\Authorizer;
use App\Access\Contracts\AuthorizerProvider;
use App\Access\Dtos\InboxMemberAuthority;
use App\Access\Dtos\OwnerAuthority;
use App\Access\Exceptions\ActorNotAllowed;
use App\Access\Models\User;
use App\Actors\Contracts\Actor;
use App\Actors\Contracts\CurrentActor;
use App\Inboxes\Contracts\InboxMemberPolicyRegistry as InboxMemberPolicyRegistryContract;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * A user's authorizer: an owner the journal's access policy admits may do anything; anyone else may do nothing. A
 * user has no stored agent profile.
 */
final readonly class OwnerAuthorizerProvider implements AuthorizerProvider
{
    public function __construct(
        private CurrentActor $actors,
        private InboxMemberPolicyRegistryContract $memberPolicies,
        private Gate $gate,
    ) {}

    /**
     * The acting user was admitted where its owner authority was installed, at sign-in or for the console; any other
     * authority is judged by the admission now.
     *
     * @throws ActorNotAllowed
     */
    public function forActor(Actor $actor): Authorizer
    {
        if ($this->isOwner($actor)) {
            return new UnrestrictedAuthorizer();
        }

        if ($this->actors->authority() instanceof InboxMemberAuthority) {
            return new InboxMemberAuthorizer($this->memberPolicies, $this->gate);
        }

        return $this->forTarget($actor);
    }

    /**
     * Whether the acting user holds owner authority: installed as an owner, or admitted now under an authority that is
     * no inbox member's.
     */
    public function isOwner(Actor $actor): bool
    {
        $authority = $this->actors->authority();

        if ($authority instanceof OwnerAuthority) {
            return true;
        }

        return ! $authority instanceof InboxMemberAuthority && $this->gate->forUser($actor)->allows('useJournal', User::class);
    }

    /**
     * @throws ActorNotAllowed
     */
    public function forTarget(Actor $target): Authorizer
    {
        if ($this->gate->forUser($target)->allows('useJournal', User::class)) {
            return new UnrestrictedAuthorizer();
        }

        if ($this->gate->forUser($target)->allows('useInboxes', User::class)) {
            return new InboxMemberAuthorizer($this->memberPolicies, $this->gate);
        }

        throw ActorNotAllowed::asNonOwner();
    }
}
