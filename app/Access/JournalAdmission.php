<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Contracts\JournalAdmission as JournalAdmissionContract;
use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Actors\Enums\ActorAbility;
use App\Bus\Exceptions\ConsoleOwnerMissing;
use App\Resolvers\Access\UserResolver;

/**
 * Only the configured owner joins the journal. With no owner configured, nobody gets in; signing up or being the first
 * account grants nothing.
 */
final readonly class JournalAdmission implements JournalAdmissionContract
{
    public function __construct(private AccessConfiguration $settings) {}

    public function admits(Actor $actor): bool
    {
        return $this->isOwner(ActorReference::of($actor));
    }

    public function admitsToInboxes(Actor $actor): bool
    {
        $reference = ActorReference::of($actor);

        if (! ActorAbility::UsesInboxInBrowser->isHeldBy($reference)) {
            return false;
        }

        return UserResolver::option($reference->id)->resolve()->filterNot(self::isDisabled(...))->isDefined();
    }

    public function isOwner(ActorReference $actor): bool
    {
        return $this->settings->ownerId !== null && $actor->isSameAs($this->owner());
    }

    public function owner(): ActorReference
    {
        $ownerId = $this->settings->ownerId ?? throw ConsoleOwnerMissing::forConsole();

        return ActorReference::forUser($ownerId);
    }

    private static function isDisabled(User $user): bool
    {
        return $user->isDisabled();
    }
}
