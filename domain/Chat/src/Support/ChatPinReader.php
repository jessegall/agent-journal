<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\CurrentActor;
use App\Engine\Domains\PageMemory;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\ChatPinData;
use Domain\Chat\Dto\PinDestination;
use Domain\Chat\Models\ChatPin;
use Domain\Chat\Policies\ChatPolicy;
use Illuminate\Support\Collection;

/**
 * Reads what is pinned at the top of a chat, as the viewer sees it.
 */
final readonly class ChatPinReader
{
    public function __construct(
        private PinDestinationReader $destinations,
        private ActorNameReader $names,
        private CurrentActor $current,
        private ChatPolicy $policy,
        private PageMemory $page,
    ) {}

    /**
     * The pins of the chat, the one pinned last first.
     *
     * @param  string  $inboxId
     * @return list<ChatPinData>
     */
    public function pinsIn(string $inboxId): array
    {
        return $this->itemsOf($inboxId, $this->savedPinsIn($inboxId));
    }

    /**
     * The pins of the chat as they are stored, the one pinned last first.
     *
     * @param  string  $inboxId
     * @return Collection<int, ChatPin>
     */
    private function savedPinsIn(string $inboxId): Collection
    {
        $pins = ChatPin::query()->inInbox($inboxId)->lastPinnedFirst()->with('openings');

        return $this->page->remember(self::class.$inboxId, static fn (): Collection => $pins->get());
    }

    /**
     * The records the chat's pins open, so a page reloads its pins only after changes of those records' types.
     *
     * @param  string  $inboxId
     * @return list<RecordReference>
     */
    public function pinnedRecordsIn(string $inboxId): array
    {
        $records = [];

        foreach ($this->savedPinsIn($inboxId) as $pin) {
            foreach ($pin->opened()->reference() as $record) {
                $records[] = $record;
            }
        }

        return $records;
    }

    /**
     * One pin; none when what it opens is gone.
     *
     * @param  ChatPin  $pin
     * @return Option<ChatPinData>
     */
    public function itemOf(ChatPin $pin): Option
    {
        return Option::fromValue(array_first($this->itemsOf($pin->inbox_id, Collection::make([
            $pin->loadMissing('openings'),
        ]))));
    }

    /**
     * The pins of the chat in their order, without those whose record or message is gone.
     *
     * @param  string  $inboxId
     * @param  Collection<int, ChatPin>  $pins
     * @return list<ChatPinData>
     */
    private function itemsOf(string $inboxId, Collection $pins): array
    {
        $destinations = $pins->map(static fn (ChatPin $pin): PinDestination => $pin->opened())->values()->all();
        $shown = $this->destinations->shownIn($inboxId, $destinations);
        $mayClose = $this->policy->write($inboxId);
        $names = $this->authorNamesOf($pins);
        $viewer = $this->current->actor();
        $items = [];

        foreach ($pins as $pin) {
            foreach (Option::fromArraysValue($shown, $pin->destination) as $found) {
                $isNew = $pin->isNewFor($viewer);

                $items[] = ChatPinData::ofPin($pin, $found, $names[$pin->actor_id], $mayClose, $isNew);
            }
        }

        return $items;
    }

    /**
     * The names of who pinned them by their actor, the viewer as you.
     *
     * @param  Collection<int, ChatPin>  $pins
     * @return array<string, string>
     */
    private function authorNamesOf(Collection $pins): array
    {
        return [
            ...$this->names->namesOfOwnersOrGone($pins),
            $this->current->actor()->actorId() => __('chat.pin.you'),
        ];
    }
}
