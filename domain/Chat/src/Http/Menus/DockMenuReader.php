<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Records\RecordTypeRegistry;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Models\DockItem;
use Illuminate\Database\Eloquent\Model;

/**
 * Reads the docked card a menu is opened on, with its record.
 */
final readonly class DockMenuReader
{
    public function __construct(private RecordTypeRegistry $records) {}

    /**
     * The docked card and its record; none for a card or a record that is gone.
     *
     * @param  MenuRequest  $request
     * @return Option<array{DockItem, Model}>
     */
    public function cardOf(MenuRequest $request): Option
    {
        $item = DockItem::query()->whereKey($request->subject)->option();

        return $item->flatMap($this->withRecord(...));
    }

    /**
     * The card with its record; none for a record that is gone.
     *
     * @param  DockItem  $item
     * @return Option<array{DockItem, Model}>
     */
    private function withRecord(DockItem $item): Option
    {
        $record = $this->records->findRecord(RecordReference::fromText($item->record));

        return $record->map(static fn (Model $found): array => [
            $item,
            $found,
        ]);
    }
}
