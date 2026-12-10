<?php

declare(strict_types=1);

namespace App\Access;

use App\Actors\ActorReference;
use App\Bus\Exceptions\ConsoleOwnerMissing;

/**
 * The access settings of config/journal.php (access), read once: the id of the one user who owns this journal, or none.
 *
 * @deprecated
 */
final readonly class AccessConfiguration
{
    public function __construct(public string|null $ownerId = null) {}

    /**
     * The configured owner, for work no user signed in to.
     *
     * @throws ConsoleOwnerMissing
     */
    public function owner(): ActorReference
    {
        $ownerId = $this->ownerId ?? throw ConsoleOwnerMissing::forConsole();

        return ActorReference::forUser($ownerId);
    }

    public function isOwner(ActorReference $actor): bool
    {
        return $this->ownerId !== null && $actor->isSameAs($this->owner());
    }
}
