<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Domains\ActorIds;
use Domain\Core\Agents\Contracts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxMemberFilters;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Reads in which inboxes someone of another journal takes part, from the origin of their members.
 */
#[Scoped]
final readonly class OutsiderReader implements Contracts\OutsiderReader
{
    public function __construct(private InboxesApi $inboxes, private ActorOriginReader $origins) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isIn(string $inboxId): bool
    {
        $memberIds = $this->inboxes->findMembers(InboxMemberFilters::inInbox($inboxId), new ActorIds());

        return $this->origins->originsOf($memberIds) !== [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isOutsider(string $actorId): bool
    {
        return $this->origins->originsOf([$actorId]) !== [];
    }
}
