<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\Contracts\AddressedRecord;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\ListedRecord;
use Domain\Chat\Entries\Dto\ReportedRecord;

/**
 * Reads how each viewer is shown the records that lines of a chat report on.
 */
final readonly class ReportedRecordReader
{
    public function __construct(private RecordTypeRegistry $types, private ActorResolver $actors) {}

    /**
     * For each viewer the records that are there and that the viewer may read, by their reference.
     *
     * @param  list<RecordReference>  $records
     * @param  list<string>  $viewerIds
     * @return array<string, array<string, ReportedRecord>>
     */
    public function namedFor(array $records, array $viewerIds): array
    {
        $found = $records === [] ? [] : $this->types->findRecords($records);
        $named = [];

        foreach ($found as $model) {
            foreach (self::shown($model) as $reported) {
                $named[RecordReference::of($model)->toText()] = $reported;
            }
        }

        $readable = array_map($this->readableBy(?, $records, $named), $viewerIds);

        return array_combine($viewerIds, $readable);
    }

    /**
     * Those of the named records the viewer may read.
     *
     * @param  string  $viewerId
     * @param  list<RecordReference>  $records
     * @param  array<string, ReportedRecord>  $named
     * @return array<string, ReportedRecord>
     */
    private function readableBy(string $viewerId, array $records, array $named): array
    {
        if ($named === []) {
            return [];
        }

        $hidden = $this->types->hiddenFrom($this->actors->actorOf($viewerId), $records);
        $hiddenTexts = array_map(static fn (RecordReference $record): string => $record->toText(), $hidden);

        return array_diff_key($named, array_flip($hiddenTexts));
    }

    /**
     * The record as a line names it; none for one without a name.
     *
     * @param  RootModel  $model
     * @return Option<ReportedRecord>
     */
    private static function shown(RootModel $model): Option
    {
        if (! $model instanceof ListedRecord) {
            return new None();
        }

        $name = $model->toListItem()->label;

        return new Some(new ReportedRecord($name, self::openingOf($model)));
    }

    /**
     * What opens the record; none for one without a page of its own.
     *
     * @param  RootModel  $model
     * @return Option<PageActionData>
     */
    private static function openingOf(RootModel $model): Option
    {
        if (! $model instanceof AddressedRecord) {
            return new None();
        }

        return new Some(PageActionData::visit($model->openLabel(), $model->address()));
    }
}
