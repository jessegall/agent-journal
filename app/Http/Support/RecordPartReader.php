<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Contracts\ReloadSignalReader;
use App\Engine\Records\RecordReference;
use App\Engine\Reflection\Reflector;
use App\Http\Actions\PageActionAccess;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\LeadingActionSignal;
use App\Http\Attributes\SettingSignal;
use App\Http\Data\ReaderActionsData;
use App\Http\Data\ReaderAdditionData;
use App\Http\Data\ReaderSettingData;
use App\Http\Data\ReaderTitleExtensionData;
use App\Http\Data\RecordReaderData;
use App\Http\Enums\ReaderPart;
use App\Http\Menus\Contracts\ContextMenuRegistry;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use App\Http\Pages\Contracts\PlacedReaderExtension;
use App\Http\Pages\Contracts\ReadableRecord;
use App\Http\Pages\Contracts\ReaderExtension;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use Inertia\LiveProp;
use WeakMap;

/**
 * Gives each part of a record's page as a live value of its own, with only the actions the viewer may take. The record
 * is looked up when a part is read, never when the page is built.
 */
#[Scoped]
final readonly class RecordPartReader
{
    /**
     * What each record says of itself, made once for all parts of one page.
     *
     * @var WeakMap<ReadableRecord, RecordReaderData>
     */
    private WeakMap $readers;

    public function __construct(
        private Journal $journal,
        private ContextMenuRegistry $menus,
        private CurrentActor $current,
        private PageActionAccess $access,
        private TitleExtensionReader $titleExtensions,
        private ReloadSignalReader $signals,
        private RecordNumberWriter $numbers,
    ) {
        $this->readers = new WeakMap();
    }

    /**
     * What the record says of itself, with the reference of its menu; its settings are a part of their own.
     */
    public function recordOf(ReadableRecord&RootModel $record): RecordReaderData
    {
        $reader = $this->readerOf($record)
            ->withSettings([])
            ->withMenuOf(RecordMenu::referenceOf($record))
            ->withNamedRecords($this->numbers, RecordReference::of($record));

        return $this->access->limit($reader, $this->current->actor());
    }

    /**
     * The settings of the record.
     *
     * @param  Closure(): RootModel  $record
     * @return LiveProp
     */
    public function settingsOf(Closure $record): LiveProp
    {
        return DataResolver::liveReadWithLateEvents(
            fn (): array => $this->readSettings($record()),
            fn (): array => $this->settingEvents($record()),
        );
    }

    /**
     * The leading actions of the record.
     *
     * @param  Closure(): RootModel  $record
     * @return LiveProp
     */
    public function actionsOf(Closure $record): LiveProp
    {
        return DataResolver::liveReadWithLateEvents(
            fn (): ReaderActionsData => $this->readActions($record()),
            fn (): array => $this->actionEvents($record()),
        );
    }

    /**
     * What the domains add to the line under the title of the record.
     *
     * @param  Closure(): RootModel  $record
     * @return LiveProp
     */
    public function marksOf(Closure $record): LiveProp
    {
        return DataResolver::liveReadWithLateEvents(
            fn (): array => $this->readMarks($record()),
            fn (): array => $this->markEvents($record()),
        );
    }

    /**
     * What the domains add to the part of the page of the record.
     *
     * @param  ReaderPart  $part
     * @param  Closure(): RootModel  $record
     * @return LiveProp
     */
    public function additionOf(ReaderPart $part, Closure $record): LiveProp
    {
        return DataResolver::liveReadWithLateEvents(
            fn (): ReaderAdditionData => $this->readAddition($part, $record()),
            fn (): array => $this->additionEvents($part, $record()),
        );
    }

    /**
     * The broadcasts that change what the record says of itself.
     *
     * @param  RootModel  $record
     * @return list<string>
     */
    public function ownEvents(RootModel $record): array
    {
        return $this->eventsAt($record, $this->signals->signalsOf($record::class));
    }

    /**
     * The broadcasts of the event groups as they happen in the record.
     *
     * @param  RootModel  $record
     * @param  list<class-string>  $groups
     * @return list<string>
     */
    private function eventsAt(RootModel $record, array $groups): array
    {
        $place = RecordReference::of($record);

        return array_map(DataResolver::broadcastNameAt(?, $place), $groups);
    }

    /**
     * The broadcasts that change the settings; none for a record without any, as its kind never gets one.
     *
     * @param  RootModel  $record
     * @return list<string>
     */
    private function settingEvents(RootModel $record): array
    {
        if ($this->readSettings($record) === []) {
            return [];
        }

        return Reflector::of($record)->findAttribute(SettingSignal::class)
            ->map(fn (SettingSignal $signal): array => $this->eventsAt($record, $signal->groups))
            ->getOrCall(fn (): array => $this->ownEvents($record));
    }

    /**
     * The broadcasts that change the leading actions: those the model of the record names, or else all of the record.
     *
     * @param  RootModel  $record
     * @return list<string>
     */
    private function actionEvents(RootModel $record): array
    {
        return Reflector::of($record)->findAttribute(LeadingActionSignal::class)
            ->map(fn (LeadingActionSignal $signal): array => $this->eventsAt($record, $signal->groups))
            ->getOrCall(fn (): array => $this->ownEvents($record));
    }

    /**
     * The settings of the record that have a value the viewer may choose.
     *
     * @param  RootModel  $record
     * @return list<ReaderSettingData>
     */
    private function readSettings(RootModel $record): array
    {
        if (! $record instanceof ReadableRecord) {
            return [];
        }

        return $this->access->limit($this->readerOf($record), $this->current->actor())->settings;
    }

    /**
     * The actions the header of the record draws as buttons.
     */
    private function readActions(RootModel $record): ReaderActionsData
    {
        $subject = RecordReference::of($record)->toText();
        $request = MenuRequest::of(RecordMenu::KEY, $subject, $this->current->actor());

        return $this->menus->withExtensions(RecordMenu::ofRecord($record), $request)->leadingActions();
    }

    /**
     * What stands in the line under the title of the record.
     *
     * @param  RootModel  $record
     * @return list<ReaderTitleExtensionData>
     */
    private function readMarks(RootModel $record): array
    {
        return $this->titleExtensions->extensionsFor(RecordReference::of($record));
    }

    /**
     * The broadcasts that change the line under the title of the record.
     *
     * @param  RootModel  $record
     * @return list<string>
     */
    private function markEvents(RootModel $record): array
    {
        return $this->eventsAt($record, $this->titleExtensions->reloadSignals(RecordReference::of($record)));
    }

    /**
     * What every enabled domain adds to the part, in the order the domains are enabled.
     */
    private function readAddition(ReaderPart $part, RootModel $record): ReaderAdditionData
    {
        $place = RecordReference::of($record);
        $added = ReaderAdditionData::from();

        foreach ($this->extensionsOf($part) as $extension) {
            $added = $extension->addTo($added, $place);
        }

        return $this->access->limit($added, $this->current->actor());
    }

    /**
     * The broadcasts that change what the domains add to the part.
     *
     * @param  ReaderPart  $part
     * @param  RootModel  $record
     * @return list<string>
     */
    private function additionEvents(ReaderPart $part, RootModel $record): array
    {
        $place = RecordReference::of($record);
        $events = [];

        foreach ($this->extensionsOf($part) as $extension) {
            array_push($events, ...array_map(
                DataResolver::broadcastNameAt(?, $place),
                $extension->reloadSignals($place),
            ));

            if ($extension instanceof PlacedReaderExtension) {
                array_push($events, ...$extension->reloadEvents($place));
            }
        }

        return array_values(array_unique($events));
    }

    /**
     * The record as it shows itself.
     */
    private function readerOf(ReadableRecord $record): RecordReaderData
    {
        return $this->readers[$record] ??= $record->toRecordReader();
    }

    /**
     * What the enabled domains add to the part.
     *
     * @param  ReaderPart  $part
     * @return list<ReaderExtension>
     */
    private function extensionsOf(ReaderPart $part): array
    {
        $extensions = $this->journal->extensions()->implementing(ReaderExtension::class)->make();

        return array_values(array_filter(
            $extensions,
            static fn (ReaderExtension $extension): bool => $extension->part()->is($part),
        ));
    }
}
