<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Policies\ChatPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the docked card a menu is opened on, with its record.
 */
#[Scoped]
final readonly class DockMenuReader
{
    public function __construct(private RecordTypeRegistry $records, private ChatPolicy $policy) {}

    /**
     * The docked card and its record; none for one that is gone, or that stands in a chat the viewer may not see.
     *
     * @param  MenuRequest  $request
     * @return Option<array{DockItem, Model}>
     */
    public function cardOf(MenuRequest $request): Option
    {
        return DockItem::findById($request->subject)
            ->filter(fn (DockItem $item): bool => $this->policy->isVisibleTo($request->actor, $item->inbox_id))
            ->flatMap($this->withRecord(...));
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

        return $record->map(static fn (Model $found): array => [$item, $found]);
    }
}
