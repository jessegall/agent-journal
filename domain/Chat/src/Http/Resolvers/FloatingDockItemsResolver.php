<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\DockItemData;
use Domain\Chat\Events\DockItemEvent;
use Domain\Chat\Http\Requests\ChatWindowsRequest;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Core\Inboxes\Models\Inbox;
use Inertia\LiveProp;
use Override;

/**
 * Gives the docked cards a tab shows as windows, each live by itself; none for one that is closed or gone, or that is in a
 * chat the viewer may not see.
 *
 * @implements PageResolver<array<string, LiveProp>>
 */
final class FloatingDockItemsResolver implements PageResolver
{
    /**
     * The open docked items requested, in the chats the viewer may see, by their id.
     *
     * @var array<string, DockItem>
     */
    private array $items;

    /**
     * What the windows show of them, by the same id.
     *
     * @var array<string, DockItemData>
     */
    private array $shown;

    public function __construct(
        private readonly ChatWindowsRequest $request,
        private readonly DockItemCardReader $itemCards,
        private readonly RecordCardRegistry $recordCards,
        private readonly ChatPolicy $policy,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): array
    {
        $items = [];

        foreach ($this->request->floatingItemIds() as $itemId) {
            $items[$itemId] = DataResolver::liveReadWithLateEvents(
                fn (): Option => Option::fromArraysValue($this->shown(), $itemId),
                fn (): array => $this->eventsOf($itemId),
            );
        }

        return $items;
    }

    /**
     * The broadcasts after which the card is read again: those of its place in the dock and of its record. None for a card
     * that is closed or gone.
     *
     * @param  string  $itemId
     * @return list<string>
     */
    private function eventsOf(string $itemId): array
    {
        foreach (Option::fromArraysValue($this->items(), $itemId) as $item) {
            $dock = DataResolver::broadcastNameAt(
                DockItemEvent::class,
                RecordReference::to(Inbox::class, $item->inbox_id),
            );

            return [$dock, ...$this->recordCards->eventsOf([RecordReference::fromText($item->record)])];
        }

        return [];
    }

    /**
     * The cards of the items, read together once for the request.
     *
     * @return array<string, DockItemData>
     */
    private function shown(): array
    {
        return $this->shown ??= array_column($this->itemCards->itemsOf(array_values($this->items())), null, 'key');
    }

    /**
     * The items, read together once for the request.
     *
     * @return array<string, DockItem>
     */
    private function items(): array
    {
        return $this->items ??= $this->readItems();
    }

    /**
     * The open items requested whose chat the viewer may see.
     *
     * @return array<string, DockItem>
     */
    private function readItems(): array
    {
        $items = DockItem::query()->whereKey($this->request->floatingItemIds())->open()->oldest('id')->get();
        $inboxIds = $items->pluck('inbox_id')->unique()->values()->all();

        return $items->whereInStrict('inbox_id', $this->policy->visibleAmong($inboxIds))->keyBy('id')->all();
    }
}
