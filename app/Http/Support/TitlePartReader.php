<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Records\RecordReference;
use App\Http\Data\ReaderTitlePartData;
use App\Http\Pages\Contracts\TitlePartExtension;

/**
 * Reads what the enabled domains add to the line under the title of a record.
 */
final readonly class TitlePartReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The parts for the record, in the order the domains are enabled.
     *
     * @param  RecordReference  $record
     * @return list<ReaderTitlePartData>
     */
    public function partsFor(RecordReference $record): array
    {
        $parts = [];

        foreach ($this->extensions() as $extension) {
            foreach ($extension->partFor($record) as $part) {
                $parts[] = $part;
            }
        }

        return $parts;
    }

    /**
     * The event groups that change the parts of the record.
     *
     * @param  RecordReference  $record
     * @return list<class-string<BusMessage>>
     */
    public function reloadSignals(RecordReference $record): array
    {
        $groups = [];

        foreach ($this->extensions() as $extension) {
            array_push($groups, ...$extension->reloadSignals($record));
        }

        return array_values(array_unique($groups));
    }

    /**
     * What the enabled domains add under titles.
     *
     * @return list<TitlePartExtension>
     */
    private function extensions(): array
    {
        return $this->journal->extensions()->implementing(TitlePartExtension::class)->make();
    }
}
