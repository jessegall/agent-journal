<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Policies;

use App\Engine\Actors\Attributes\DecidesForUsers;
use App\Engine\Actors\Contracts\Actor;
use Domain\JournalLinks\Models\GuestLink;
use Domain\JournalLinks\Support\GuestHosts;
use Illuminate\Container\Attributes\Scoped;

/**
 * A guest link is ended by anybody who may invite into its chat.
 */
#[Scoped]
#[DecidesForUsers]
final readonly class GuestLinkPolicy
{
    public function __construct(private GuestHosts $hosts) {}

    /**
     * Whether the actor may end the link.
     */
    public function delete(Actor $actor, GuestLink $link): bool
    {
        return $this->hosts->mayInvite($actor->actorId(), $link->inbox_id);
    }
}
