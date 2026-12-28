<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\RootModel;
use App\Engine\Records\RecordReference;
use App\Http\Actions\PageActionAccess;
use App\Http\Data\RecordReaderData;
use App\Http\Menus\Contracts\ContextMenuRegistry;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use App\Http\Pages\Contracts\PlacedReaderExtension;
use App\Http\Pages\Contracts\ReaderExtension;

/**
 * Gives a record's reader the record's menu, then what every enabled domain adds to all readers, with only the actions
 * the viewer may take.
 */
final readonly class ReaderDecorator
{
    public function __construct(
        private Journal $journal,
        private ContextMenuRegistry $menus,
        private CurrentActor $current,
        private PageActionAccess $access,
        private RecordNumberWriter $numbers,
        private TitleExtensionReader $titleExtensions,
    ) {}

    /**
     * The record's reader with its menu, then every domain's part, in the order the domains are enabled.
     */
    public function applyTo(RecordReaderData $reader, RootModel $record): RecordReaderData
    {
        $reference = RecordReference::of($record);
        $recordMenu = RecordMenu::referenceOf($record);

        $request = MenuRequest::of(RecordMenu::KEY, $reference->toText(), $this->current->actor());

        $menu = $this->menus->withExtensions(RecordMenu::ofRecord($record), $request);
        $added = $reader->withContextMenu($recordMenu, $menu)->withNamedRecords($this->numbers, $reference);

        foreach ($this->extensions() as $extension) {
            $added = $extension->addTo($added, $reference);
        }

        $added = $added->withTitleExtensions($this->titleExtensions->extensionsFor($reference));

        return $this->access->limit($added, $this->current->actor());
    }

    /**
     * The event groups that change what the enabled domains add to the record's reader.
     *
     * @param  RootModel  $record
     * @return list<class-string<BusMessage>>
     */
    public function reloadSignals(RootModel $record): array
    {
        $reference = RecordReference::of($record);
        $groups = $this->titleExtensions->reloadSignals($reference);

        foreach ($this->extensions() as $extension) {
            array_push($groups, ...$extension->reloadSignals($reference));
        }

        $unique = array_unique($groups);

        return array_values($unique);
    }

    /**
     * The broadcasts of other records that change what the domains add to the record.
     *
     * @param  RootModel  $record
     * @return list<string>
     */
    public function reloadEvents(RootModel $record): array
    {
        $reference = RecordReference::of($record);
        $events = [];

        foreach ($this->extensions() as $extension) {
            if ($extension instanceof PlacedReaderExtension) {
                array_push($events, ...$extension->reloadEvents($reference));
            }
        }

        return $events;
    }

    /**
     * Every part the enabled domains add to readers.
     *
     * @return list<ReaderExtension>
     */
    private function extensions(): array
    {
        return $this->journal->extensions()->implementing(ReaderExtension::class)->make();
    }
}
