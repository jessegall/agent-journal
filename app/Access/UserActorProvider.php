<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Dtos\InboxMemberAuthority;
use App\Access\Dtos\OwnerAuthority;
use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Actors\Contracts\ActorProvider;
use App\Actors\Exceptions\ActorUnavailable;
use App\Resolvers\Access\UserResolver;
use Illuminate\Contracts\Auth\Access\Gate;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Users as actors: a user that exists and that the journal's admission lets in, as the owner or as an inbox member.
 *
 * @deprecated
 */
final readonly class UserActorProvider implements ActorProvider
{
    private const string STORED = 'its stored access';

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
     * The owner holds everything and a user who uses inboxes holds what inbox members hold; anyone else holds none.
     */
    public function authority(Actor $actor): Option
    {
        $user = $this->gate->forUser($actor);

        if ($user->allows('useJournal', User::class)) {
            return Some::create(new OwnerAuthority(self::STORED));
        }

        if ($user->allows('useInboxes', User::class)) {
            return Some::create(new InboxMemberAuthority(self::STORED));
        }

        return None::create();
    }

    /**
     * Whether the user uses the journal, as its owner or in its inboxes.
     */
    private function usesJournal(User $user): bool
    {
        return $this->gate->forUser($user)->any(['useJournal', 'useInboxes'], User::class);
    }
}
