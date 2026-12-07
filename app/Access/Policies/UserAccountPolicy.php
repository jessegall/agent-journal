<?php

declare(strict_types=1);

namespace App\Access\Policies;

use App\Access\AccessConfiguration;
use App\Access\Contracts\OwnerPolicy;
use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Actors\Enums\ActorAbility;
use App\Resolvers\Access\UserResolver;

/**
 * Who may use the journal: only the configured owner uses all of it, and an enabled user who uses inboxes in the
 * browser uses its inboxes. Only the owner disables a user account.
 */
final readonly class UserAccountPolicy implements OwnerPolicy
{
    public function __construct(private AccessConfiguration $settings) {}

    public static function model(): string
    {
        return User::class;
    }

    /**
     * Only the configured owner uses the journal; with no owner configured, nobody does.
     */
    public function useJournal(Actor $caller): bool
    {
        return $this->settings->isOwner(ActorReference::of($caller));
    }

    /**
     * An enabled user who uses inboxes in the browser uses the inboxes it is a member of.
     */
    public function useInboxes(Actor $caller): bool
    {
        $reference = ActorReference::of($caller);

        if (! ActorAbility::UsesInboxInBrowser->isHeldBy($reference)) {
            return false;
        }

        return UserResolver::option($reference->id)->resolve()->filterNot(self::isDisabled(...))->isDefined();
    }

    private static function isDisabled(User $user): bool
    {
        return $user->isDisabled();
    }
}
