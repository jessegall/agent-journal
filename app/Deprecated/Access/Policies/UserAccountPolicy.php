<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Policies;

use App\Deprecated\Access\AccessConfiguration;
use App\Deprecated\Access\Models\User;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\Actor;
use App\Deprecated\Actors\Enums\ActorAbility;
use App\Deprecated\Resolvers\Access\UserResolver;

/**
 * Who may use the journal: only the configured owner uses all of it, and an enabled user who uses inboxes in the
 * browser uses its inboxes. Only the owner disables a user account.
 *
 * @deprecated
 */
final readonly class UserAccountPolicy
{
    public function __construct(private AccessConfiguration $settings) {}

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
