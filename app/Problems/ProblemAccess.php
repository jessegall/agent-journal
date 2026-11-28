<?php

declare(strict_types=1);

namespace App\Problems;

use App\Access\Contracts\JournalAdmission;
use App\Actors\Contracts\CurrentActor;
use App\Values\InboxMemberAuthority;

/**
 * The one check every Problems read, write and view uses: the actor is the journal's admitted owner, signed in
 * with more than an inbox member's authority.
 */
final readonly class ProblemAccess
{
    public function __construct(private CurrentActor $actors, private JournalAdmission $admission) {}

    public function isOwner(): bool
    {
        return $this->actors->hasActor()
            && ! ($this->actors->authority() instanceof InboxMemberAuthority)
            && $this->actors->actor()->isSameAs($this->admission->owner());
    }
}
