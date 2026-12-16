<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\CurrentActor;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\DockItemData;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Http\Request;
use Override;

/**
 * Reads the docked cards a tab floats as windows, by the ids it names, at most six; a closed one, one that is gone and
 * one of a chat the viewer is not in are left out.
 *
 * @implements PageResolver<list<DockItemData>>
 */
final readonly class FloatingDockItemsResolver implements PageResolver
{
    /**
     * The header in which a page names the docked items it floats.
     */
    private const string ITEMS_HEADER = 'X-Floating-Dock-Items';

    public function __construct(
        private Request $request,
        private CurrentActor $current,
        private InboxesApi $inboxes,
        private DockItemCardReader $itemCards,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): array
    {
        $namedIds = $this->namedIds();
        $named = array_slice($namedIds, 0, DockItem::MAX_OPEN);
        $inboxKeys = $this->inboxes->forActor($this->current->actor())->modelKeys();
        $inboxIdTexts = array_map(strval(...), $inboxKeys);
        $inboxIds = array_values($inboxIdTexts);
        $items = DockItem::query()->whereKey($named)->openInAny($inboxIds)->get()->all();

        return $this->itemCards->itemsOf($items);
    }

    /**
     * The ids of the docked items the page requested.
     *
     * @return list<string>
     */
    private function namedIds(): array
    {
        $named = (string) $this->request->header(self::ITEMS_HEADER, '');
        $ids = explode(',', $named);

        return array_values(array_filter($ids));
    }
}
