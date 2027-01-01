<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Extensions;

use App\Engine\Actors\ActorResolver;
use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordMoments;
use Domain\JournalLinks\Data\GuestMomentData;
use Domain\JournalLinks\Models\GuestLink;
use Override;

/**
 * The places in a conversation where a guest joined.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class GuestMoments implements RecordMoments
{
    public function __construct(private ActorResolver $actors) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function model(): string
    {
        return GuestLink::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function momentsOf(array $recordIds): array
    {
        $moments = [];

        foreach (GuestLink::query()->whereKey($recordIds)->limit(count($recordIds))->get() as $link) {
            foreach ($link->guest_actor_id as $guestActorId) {
                $moments[$link->id] = $this->momentOf($link, $guestActorId);
            }
        }

        return $moments;
    }

    /**
     * The line of the visit.
     */
    private function momentOf(GuestLink $link, string $guestActorId): GuestMomentData
    {
        $line = $link->with_earlier
            ? __('journal-links.guest.moment.earlier')
            : __('journal-links.guest.moment.new');

        return new GuestMomentData(
            PageComponentData::ofPage(self::class, 'components/composer/GuestJoinedLine'),
            RecordReference::to(GuestLink::class, $link->id)->toText(),
            __('journal-links.guest.moment.label'),
            $this->actors->actorOf($guestActorId)->name(),
            $line,
        );
    }
}
