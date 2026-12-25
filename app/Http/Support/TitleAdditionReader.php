<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Records\RecordReference;
use App\Http\Data\ReaderTitleAdditionData;
use App\Http\Pages\Contracts\TitleAdditionExtension;

/**
 * Reads what the enabled domains add to the line under the title of a record.
 */
final readonly class TitleAdditionReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The additions for the record, in the order the domains are enabled.
     *
     * @param  RecordReference  $record
     * @return list<ReaderTitleAdditionData>
     */
    public function additionsFor(RecordReference $record): array
    {
        $additions = [];

        foreach ($this->extensions() as $extension) {
            foreach ($extension->additionFor($record) as $addition) {
                $additions[] = $addition;
            }
        }

        return $additions;
    }

    /**
     * The event groups that change the additions of the record.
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
     * @return list<TitleAdditionExtension>
     */
    private function extensions(): array
    {
        return $this->journal->extensions()->implementing(TitleAdditionExtension::class)->make();
    }
}
