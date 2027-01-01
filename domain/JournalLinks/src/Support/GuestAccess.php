<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\JournalLinks\Models\GuestLink;

/**
 * Which guest links of a chat still have what they stand on.
 */
final readonly class GuestAccess
{
    public function __construct(private InboxesApi $inboxes, private GuestHosts $hosts) {}

    /**
     * The ids of the links that may not stand any more.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    public function lostIn(string $inboxId): array
    {
        $memberIds = $this->inboxes->findMany(InboxFilters::all()->only($inboxId)->withMembers())
            ->flatMap(static fn (InboxContract $inbox): array => $inbox->memberActorIds())
            ->values()
            ->all();

        return GuestLink::query()->forInbox($inboxId)->notEnded()->limit(GuestPlaces::IN_CHAT_LIMIT)->get()
            ->reject($this->stands(?, $inboxId, $memberIds))
            ->map(static fn (GuestLink $link): string => $link->id)
            ->values()
            ->all();
    }

    /**
     * Whether the inviter may still invite and the guest, if one joined, is still a member.
     *
     * @param  GuestLink  $link
     * @param  string  $inboxId
     * @param  list<string>  $memberIds
     * @return bool
     */
    private function stands(GuestLink $link, string $inboxId, array $memberIds): bool
    {
        $isGuestGone = $link->guest_actor_id
            ->filter(in_array(?, $memberIds, true))
            ->isEmpty() && $link->guest_actor_id->isDefined();

        return ! $isGuestGone && $this->hosts->mayInvite($link->inviter_actor_id, $inboxId);
    }
}
