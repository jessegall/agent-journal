<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Contracts\JournalAdmission;
use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Actors\Contracts\ActorProvider;
use App\Actors\Exceptions\ActorUnavailable;
use App\Inboxes\Contracts\InboxEligibility;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Users as actors: a user that exists and that the journal's admission lets in, as the owner or as an inbox member.
 */
final readonly class UserActorProvider implements ActorProvider
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private UserResolver $user,

        // ----------[ Dependencies ]----------

        private JournalAdmission $admission,
        private InboxEligibility $inboxes,

    ) {}

    public function actor(ActorReference $identity): Actor
    {
        $found = $this->user->option($identity->id)->resolve();
        $admitted = $found->filter(fn (User $user) => $this->admission->admits($user) || $this->inboxes->isAdmitted($identity));
        $unavailable = ActorUnavailable::forIdentity($identity);

        return $admitted->getOrThrow($unavailable);
    }
}
