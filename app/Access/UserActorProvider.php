<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Actors\Contracts\ActorProvider;
use App\Actors\Exceptions\ActorUnavailable;
use App\Resolvers\Access\UserResolver;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * Users as actors: a user that exists and that the journal's admission lets in, as the owner or as an inbox member.
 */
final readonly class UserActorProvider implements ActorProvider
{
    public function __construct(

        private Gate $gate,

    ) {}

    public function actor(ActorReference $identity): Actor
    {
        $found = UserResolver::option($identity->id)->resolve();
        $admitted = $found->filter($this->usesJournal(...));
        $unavailable = ActorUnavailable::forIdentity($identity);

        return $admitted->getOrThrow($unavailable);
    }

    /**
     * Whether the user uses the journal, as its owner or in its inboxes.
     */
    private function usesJournal(User $user): bool
    {
        return $this->gate->forUser($user)->any(['useJournal', 'useInboxes'], User::class);
    }
}
