<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Records\RecordReference;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\VisibleRecordReader;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Database\Eloquent\Model;
use PhpOption\Option;

/**
 * Reads the docked card a menu is opened on, when the viewer is in its chat and can see its record.
 */
final readonly class DockMenuReader
{
    public function __construct(private InboxesApi $inboxes, private VisibleRecordReader $records) {}

    /**
     * The docked card and its record; none for a card of a chat the viewer is not in or of a record the viewer cannot
     * see.
     *
     * @param  MenuRequest  $request
     * @return Option<array{DockItem, Model}>
     */
    public function cardOf(MenuRequest $request): Option
    {
        $item = DockItem::query()->whereKey($request->subject)->option()->filter(fn (DockItem $found): bool => $this->isShown($found, $request));

        return $item->flatMap(fn (DockItem $found): Option => $this->withRecord($found, $request));
    }

    /**
     * Whether the card's chat is shown to the viewer.
     */
    private function isShown(DockItem $item, MenuRequest $request): bool
    {
        return $this->inboxes->shownInboxOf($request->actor, $item->inbox_id)->isDefined();
    }

    /**
     * The card with its record, when the viewer can see the record.
     *
     * @param  DockItem  $item
     * @param  MenuRequest  $request
     * @return Option<array{DockItem, Model}>
     */
    private function withRecord(DockItem $item, MenuRequest $request): Option
    {
        $record = $this->records->find(RecordReference::fromText($item->record), $request->actor);

        return $record->map(static fn (Model $found): array => [
            $item,
            $found,
        ]);
    }
}
