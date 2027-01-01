<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Actors\ActorResolver;
use App\Http\Data\PageActionData;
use Carbon\CarbonImmutable;
use Domain\JournalLinks\Commands\EndGuestLink\EndGuestLinkCommand;
use Domain\JournalLinks\Data\GuestRowData;
use Domain\JournalLinks\Models\GuestLink;

/**
 * The guest links of a chat that stand, as its members see them.
 */
final readonly class GuestRowReader
{
    /**
     * How long after the last sign of its page a guest still counts as online, in seconds.
     */
    private const int ONLINE_SECONDS_LIMIT = 45;

    public function __construct(private ActorResolver $actors) {}

    /**
     * The rows of the chat, the oldest first.
     *
     * @param  string  $inboxId
     * @return list<GuestRowData>
     */
    public function read(string $inboxId): array
    {
        return GuestLink::query()->forInbox($inboxId)->notEnded()->oldest('id')->limit(GuestPlaces::IN_CHAT_LIMIT)
            ->get()
            ->map($this->rowOf(...))
            ->values()
            ->all();
    }

    /**
     * The row of one link.
     */
    private function rowOf(GuestLink $link): GuestRowData
    {
        $isJoined = $link->joined_at->isDefined();
        $until = $isJoined ? $link->ends_at : $link->join_by;
        $label = $isJoined ? __('journal-links.guest.end_access') : __('journal-links.guest.end_link');
        $end = PageActionData::ofCommand($label, EndGuestLinkCommand::class, $link->id)->asDangerous();

        return GuestRowData::from([
            'id' => $link->id,
            'name' => $this->nameOf($link),
            'isJoined' => $isJoined,
            'isOnline' => $this->isOnline($link),
            'role' => __('journal-links.guest.role.read'),
            'until' => $until->toIso8601ZuluString(),
            'end' => $end,
        ]);
    }

    /**
     * The name of the guest of the link; that of a link nobody took says so.
     */
    private function nameOf(GuestLink $link): string
    {
        return $link->guest_actor_id
            ->map(fn (string $actorId): string => $this->actors->actorOf($actorId)->name())
            ->getOrElse(__('journal-links.guest.unused'));
    }

    /**
     * Whether the page of the guest was seen just now.
     */
    private function isOnline(GuestLink $link): bool
    {
        $since = CarbonImmutable::now()->subSeconds(self::ONLINE_SECONDS_LIMIT);

        return $link->seen_at->filter(static fn ($seen): bool => $seen->greaterThan($since))->isDefined();
    }
}
