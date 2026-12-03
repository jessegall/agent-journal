<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Actors\ActorReference;
use App\Inboxes\Contracts\InboxParticipationEnding;
use App\Inboxes\InboxAddresses;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Models\InboxMember;
use App\Support\Time\Contracts\ServerClock;

/**
 * An actor that may no longer take part in chats leaves every chat it is attached to, each chat's address following
 * its members left.
 */
final readonly class ChatDepartureService implements InboxParticipationEnding
{
    public function __construct(private ServerClock $clock, private InboxAddresses $addresses) {}

    public function endInEnvironment(ActorReference $user, string|null $environmentId): void
    {
        $this->leaveAll($user);
    }

    public function endEverywhere(ActorReference $user): void
    {
        $this->leaveAll($user);
    }

    public function endForRetirement(ActorReference $agent): void
    {
        $this->leaveAll($agent);
    }

    private function leaveAll(ActorReference $actor): void
    {
        $chats = Inbox::query()
            ->unnamed()
            ->attachedTo($actor)
            ->limit(InboxMember::ATTACHED_LIMIT)
            ->pluck('id');

        foreach ($chats as $inboxId) {
            $this->addresses->changeMembers(
                (string) $inboxId,
                fn () => $this->leave((string) $inboxId, $actor),
            );
        }
    }

    /**
     * The actor leaves the inbox now, if it is a member.
     */
    private function leave(string $inboxId, ActorReference $actor): void
    {
        $member = InboxMember::findActive($inboxId, $actor);

        if ($member !== null) {
            $member->leave($this->clock->now());
        }
    }
}
