<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\UserReader;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\InboxFilters;
use Domain\JournalLinks\Exceptions\GuestLinkRefused;
use Domain\JournalLinks\Models\JournalLink;

/**
 * Who may let a guest into which chat: a user who takes part in full and may change it, never an agent.
 */
final readonly class GuestHosts
{
    public function __construct(
        private InboxesApi $inboxes,
        private UserReader $users,
        private ActorResolver $actors,
    ) {}

    /**
     * Whether the actor may invite into the chat of the inbox. A chat shared with another journal and one in the
     * archive take no guest.
     */
    public function mayInvite(string $actorId, string $inboxId): bool
    {
        if ($this->users->among([$actorId]) === [] || JournalLink::query()->forInbox($inboxId)->exists()) {
            return false;
        }

        $filters = InboxFilters::changeableBy($this->actors->actorOf($actorId))->only($inboxId)->withMembers();

        return $this->inboxes->findMany($filters)
            ->filter(self::isOpenTo($actorId, ?))
            ->isNotEmpty();
    }

    /**
     * The actor as the one who invites into the chat; refused when it may not.
     */
    public function inviterFor(string $actorId, string $inboxId): string
    {
        if (! $this->mayInvite($actorId, $inboxId)) {
            throw GuestLinkRefused::closed();
        }

        return $actorId;
    }

    /**
     * Whether the actor takes part in full in a chat that is not in the archive.
     */
    private static function isOpenTo(string $actorId, InboxContract $inbox): bool
    {
        $isFull = $inbox->memberAccessOf($actorId)
            ->filter(static fn (InboxAccess $access): bool => $access->is(InboxAccess::Full))
            ->isDefined();

        return $isFull && ! $inbox->isArchived;
    }
}
