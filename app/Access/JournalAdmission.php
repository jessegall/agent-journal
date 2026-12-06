<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Contracts\JournalAdmission as JournalAdmissionContract;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Bus\Exceptions\ConsoleOwnerMissing;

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

    public function isOwner(ActorReference $actor): bool
    {
        return $this->settings->ownerId !== null && $actor->isSameAs($this->owner());
    }

    public function owner(): ActorReference
    {
        $ownerId = $this->settings->ownerId ?? throw ConsoleOwnerMissing::forConsole();

        return ActorReference::forUser($ownerId);
    }
}
