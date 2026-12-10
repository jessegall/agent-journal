<?php

declare(strict_types=1);

namespace Domain\Problems\Support;

use App\Access\AccessConfiguration;
use App\Access\Dtos\InboxMemberAuthority;
use App\Actors\Contracts\CurrentActor;

/**
 * The one check every problems read, write and view uses: the actor is the journal's admitted owner, signed in
 * with more than an inbox member's authority.
 *
 * @deprecated
 */
final readonly class ProblemAccess
{
    public function __construct(private CurrentActor $actors, private AccessConfiguration $access) {}

    public function isOwner(): bool
    {
        return $this->actors->hasActor()
            && ! ($this->actors->authority() instanceof InboxMemberAuthority)
            && $this->access->isOwner($this->actors->actor());
    }
}
